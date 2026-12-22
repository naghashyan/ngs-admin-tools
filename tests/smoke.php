<?php

declare(strict_types=1);

use ngs\AdminTools\dal\binparams\NgsCmsParamsBin;
use ngs\AdminTools\dal\dto\UserSessionsDto;
use ngs\AdminTools\dal\mappers\UserSessionsMapper;
use ngs\AdminTools\managers\executors\ExcelExportExecutor;
use ngs\AdminTools\managers\SessionManager;
use ngs\AdminTools\managers\UserManager;
use ngs\AdminTools\managers\notification\pushNotifications\PubNubPushNotificationSender;
use ngs\AdminTools\templater\NgsSmartyTemplater;
use ngs\AdminTools\util\MathUtil;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$root = dirname(__DIR__);
$fixture = sys_get_temp_dir() . '/ngs-admin-smoke-' . bin2hex(random_bytes(8));
$originalDirectory = getcwd();
mkdir($fixture, 0700);
foreach (['htdocs', 'conf', 'templates'] as $directory) {
    mkdir("$fixture/$directory");
}
file_put_contents("$fixture/conf/modules.json", '{"default":{"default":{"dir":"app"}}}');
chdir("$fixture/htdocs");

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

try {
    $_SERVER['HTTP_HOST'] = 'example.test';
    $_SERVER['REQUEST_URI'] = '/';
    require "$root/vendor/autoload.php";
    require __DIR__ . "/sql.php";
    checkSqlBuilders();

    $classCount = 0;
    $sourceFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/src"));
    foreach ($sourceFiles as $file) {
        if ($file->getExtension() !== 'php' || !preg_match('/^namespace ([^;]+);/m', file_get_contents($file->getPathname()), $matches)) {
            continue;
        }
        $class = $matches[1] . '\\' . $file->getBasename('.php');
        expect(class_exists($class) || interface_exists($class) || trait_exists($class), "Autoload failed for $class");
        $classCount++;
    }

    $smarty = new NgsSmartyTemplater(false);
    $smarty->setCompileDir("$fixture/templates/compile");
    $smarty->setTemplateDir("$root/src/templates");
    $templates = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/src/templates"));
    $templateCount = 0;
    foreach ($templates as $file) {
        if ($file->getExtension() === 'tpl') {
            $smarty->createTemplate($file->getPathname())->compileTemplateSource();
            $templateCount++;
        }
    }
    $smarty->assign('values', ['first', 'second']);
    expect($smarty->fetch('string:{if in_array("second", $values)}{$values|count}{/if}') === '2', 'Smarty modifiers did not render');
    require __DIR__ . "/templates.php";
    checkTemplateRendering($smarty);
    expect((float) MathUtil::getValueByFormula('2+3', []) === 5.0, 'Formula parser result changed');

    $params = new NgsCmsParamsBin();
    $params->setSortBy('items.name');
    $params->setOrderBy('asc');
    expect($params->getSortBy() === 'items.name' && $params->getOrderBy() === 'ASC', 'Qualified sort was not preserved');
    $params->setSortBy(null);
    $params->setOrderBy(null);
    expect($params->getSortBy() === 'id' && $params->getOrderBy() === 'DESC', 'Sort defaults were not applied');
    $params->setFilter(['table' => 'items']);
    $bindings = [];
    $filter = [['fieldName' => 'active', 'conditionType' => 'checkbox', 'searchValue' => 1]];
    $condition = $params->getWhereConditionFromFilter($filter, 'and', $bindings);
    expect(str_contains($condition, '?') && $bindings === [1], 'Checkbox filter did not bind its value');

    // Substitute only the persistence boundary. The normal token and session code runs.
    $mapper = new class extends UserSessionsMapper {
        public ?UserSessionsDto $session = null;

        public function __construct() {}

        public function selectByPK($id, array $cache = ['cache' => false, 'ttl' => 3600]): ?object
        {
            return $id === 42 ? $this->session : null;
        }
    };
    new ReflectionProperty(UserSessionsMapper::class, 'instance')->setValue(null, $mapper);
    NGS()->define('jwt-token-key', bin2hex(random_bytes(32)));
    $token = UserManager::getInstance()->createToken([
        'sid' => 42, 'userId' => 7, 'userLevel' => 1, 'platform' => 'test',
        'ip' => '127.0.0.1', 'apiKeyId' => 1, 'host' => 'example.test',
        'uuid' => null, 'expireDate' => 60,
    ]);
    $mapper->session = new UserSessionsDto();
    $mapper->session->setAccessToken($token);
    $_COOKIE['_im_token'] = $token;
    $manager = new SessionManager();
    $session = $manager->getSessionUser();
    expect($session->getUserId() === 7 && !$session->getIsExpired(), 'Stored session did not validate');
    $mapper->session = null;
    expect(!UserManager::getInstance()->validateSessionUser(42, $token), 'Deleted session remained valid in storage');

    $export = new ReflectionClass(ExcelExportExecutor::class)->newInstanceWithoutConstructor();
    $csv = fopen("$fixture/example.csv", 'wb');
    fputcsv($csv, ['=1+1', 42, 'prefix\\suffix'], escape: '');
    fclose($csv);
    $result = new ReflectionMethod(ExcelExportExecutor::class, 'convertCsvToExcel')->invoke($export, $fixture, ['example.csv']);
    expect($result['success'], 'Failed to write XLSX');
    $workbook = IOFactory::load("$fixture/example.xlsx");
    $sheet = $workbook->getActiveSheet();
    expect($sheet->getCell('A1')->getDataType() === DataType::TYPE_STRING && $sheet->getCell('A1')->getValue() === '=1+1', 'Export did not preserve text');
    expect($sheet->getCell('B1')->getValue() === 42 && $sheet->getCell('C1')->getValue() === 'prefix\\suffix', 'Export changed ordinary values');
    $workbook->disconnectWorksheets();

    $sender = PubNubPushNotificationSender::getInstance([
        'NOTIFICATION_PUBLISH_KEY' => 'fixture-publish',
        'NOTIFICATION_SUBSCRIBE_KEY' => 'fixture-subscribe',
        'NOTIFICATION_SECRET_KEY' => 'fixture-secret',
        'NOTIFICATION_UUID' => 'fixture-user',
        'NOTIFICATION_SDK_LINK' => 'https://example.test/pubnub.js',
    ]);
    expect($sender->getUuid() === 'fixture-user', 'PubNub SDK configuration failed');

    echo sprintf("PHP %s: %d PHP symbols and %d templates checked. Runtime smoke tests passed.\n", PHP_VERSION, $classCount, $templateCount);
} finally {
    restore_error_handler();
    chdir($originalDirectory);
    $entries = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($fixture, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($entries as $entry) {
        $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
    }
    rmdir($fixture);
}
