<?php

declare(strict_types=1);

use ngs\AdminTools\dal\binparams\NgsCmsParamsBin;
use ngs\AdminTools\dal\dto\AbstractCmsDto;
use ngs\AdminTools\dal\dto\NgsRuleDto;
use ngs\AdminTools\dal\mappers\AbstractCmsMapper;
use ngs\AdminTools\dal\mappers\NgsRuleMapper;
use ngs\AdminTools\managers\AbstractCmsManager;
use ngs\AdminTools\managers\NgsRuleManager;
use ngs\dal\connectors\MysqlPDO;

final class SqlFixtureDto extends AbstractCmsDto
{
    protected string $tableName = 'ngs_sql_fixture';
    protected array $mapArray = ['id' => [], 'name' => [], 'enabled' => [], 'status' => []];
    protected $id;
    protected $name;
    protected $enabled;
    protected $status;

    public function getStatus(): ?string
    {
        return $this->status;
    }
}

function checkSqlBuilders(): void
{
    $name = "D'Angelo";
    $params = new NgsCmsParamsBin();
    $params->setVersion(2);
    $params->setFilter([
        'table' => 'ngs_sql_fixture',
        'filter' => [
            'or' => [
                ['fieldName' => 'name', 'conditionType' => 'text', 'conditionValue' => 'equal', 'searchValue' => $name],
                ['fieldName' => 'enabled', 'conditionType' => 'checkbox', 'searchValue' => 1],
            ],
            'and' => [['fieldName' => 'id', 'conditionType' => 'in', 'searchValue' => ['keep-a', 'keep-b']]],
        ],
    ]);
    $where = $params->getWhereCondition();
    expect($where['params'] === [$name, 1, 'keep-a', 'keep-b'], 'AND/OR groups lost or reordered bindings');
    expect(str_contains($where['condition'], ' OR ') && str_contains($where['condition'], ' AND '), 'Bulk selection lost a boolean group');
    expect(substr_count($where['condition'], '?') === 4 && !str_contains($where['condition'], $name), 'Filter data appeared in SQL text');

    $legacy = new NgsCmsParamsBin();
    $legacy->setWhereAndCondition(['dto' => new SqlFixtureDto(), 'field' => 'id'], '(keep-a,keep-b)', 'IN');
    expect($legacy->getWhereCondition()['params'] === ['keep-a', 'keep-b'], 'Legacy list did not bind string IDs');

    foreach (['tableName', 'fieldName'] as $key) {
        $item = ['fieldName' => 'name', 'conditionType' => 'text', 'conditionValue' => 'equal', 'searchValue' => $name];
        $item[$key] = 'invalid identifier';
        $bindings = [];
        try {
            $params->getWhereConditionFromFilter([$item], 'and', $bindings);
            throw new RuntimeException("Accepted invalid filter $key");
        } catch (InvalidArgumentException) {
            expect($bindings === [], 'Invalid filter appended bindings');
        }
    }

    $rules = new class extends NgsRuleManager {
        public function getRuleClassInfo(NgsRuleDto $rule): array
        {
            return ['dtoClass' => SqlFixtureDto::class, 'selectFields' => [
                'id',
                ['field_name' => 'COUNT(*)', 'alias' => 'row_count', 'functional' => true],
            ]];
        }
    };
    $aggregate = new NgsRuleDto();
    $aggregate->setConditions(json_encode(['and' => [
        ['fieldName' => 'row_count', 'conditionType' => 'number', 'conditionValue' => 'greater', 'searchValue' => 0],
    ]], JSON_THROW_ON_ERROR));
    $ordinary = new NgsRuleDto();
    $ordinary->setConditions(json_encode(['search' => [
        'searchKeys' => [$name],
        'searchableFields' => [['field' => '`ngs_sql_fixture`.`name`', 'fullMatch' => true]],
    ]], JSON_THROW_ON_ERROR));
    $query = $rules->getSqlConditionFromRules([$aggregate, $ordinary], false);
    expect($query['params'] === [$name, 0], 'WHERE and HAVING bindings were not in SQL order');
    expect(substr_count($query['condition'], '?') === 2 && !str_contains($query['condition'], $name), 'Rule data appeared in SQL text');

    $mapper = new class extends AbstractCmsMapper {
        public array $writes = [];

        public function __construct() {}

        public function getTableName(): string
        {
            return 'ngs_sql_fixture';
        }

        public function createDto(): SqlFixtureDto
        {
            return new SqlFixtureDto();
        }

        public function hasSoftDelete(): bool
        {
            return true;
        }

        public function executeUpdate(string $sqlQuery, array $params = []): ?int
        {
            $this->writes[] = [$sqlQuery, $params];
            return isset($this->dbms) ? parent::executeUpdate($sqlQuery, $params) : 1;
        }
    };
    $manager = new class ($mapper) extends AbstractCmsManager {
        public function __construct(private AbstractCmsMapper $fixtureMapper) {}

        public function getMapper(): AbstractCmsMapper
        {
            return $this->fixtureMapper;
        }
    };
    expect(!$mapper->deleteByParams(new NgsCmsParamsBin()) && $mapper->writes === [], 'Unfiltered deletion reached the write path');
    expect(!$manager->deleteByParams(new NgsCmsParamsBin(), false), 'Bulk deletion accepted an empty selection filter');

    if (getenv('NGS_SQL_TEST_LOCAL_SOCKET') !== false) {
        // Use temporary tables on an explicitly selected disposable local test server.
        $socket = getenv('NGS_SQL_TEST_LOCAL_SOCKET');
        expect(ini_get('pdo_mysql.default_socket') === $socket, 'Set PDO to the disposable SQL socket');
        $db = new MysqlPDO('localhost', 'root', '', 'mysql', 'utf8mb4');
        $db->exec('CREATE TEMPORARY TABLE ngs_sql_fixture (id VARCHAR(30) PRIMARY KEY, name VARCHAR(100), enabled INT, status VARCHAR(10))');
        $insert = $db->prepare('INSERT INTO ngs_sql_fixture (id, name, enabled, status) VALUES (?, ?, ?, ?)');
        $insert->execute(['keep-a', $name, 0, 'draft']);
        $insert->execute(['keep-b', 'Ada', 1, 'active']);
        $insert->execute(['outside', $name, 1, 'active']);
        $statement = $db->prepare($query['condition']);
        $statement->execute($query['params']);
        expect(count($statement->fetchAll()) === 2, 'Rule query returned unexpected rows');
        $mapper->dbms = $db;
        expect($mapper->getIdsByParams($params) === ['keep-a', 'keep-b'], 'Filter returned rows outside the bulk selection');
        expect(count($mapper->getItemsByIds(['keep-b', 'outside'])) === 2, 'String IDs failed against native prepares');
        expect($manager->deleteByParams($params, false), 'Filtered CMS bulk deletion failed');
        $remaining = $db->query('SELECT id, status FROM ngs_sql_fixture ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
        expect($remaining === ['keep-b' => 'deleted', 'outside' => 'active'], 'Draft/soft deletion escaped the selected rows');

        $db->exec('CREATE TEMPORARY TABLE ngs_rules (id INT PRIMARY KEY)');
        $db->exec('INSERT INTO ngs_rules VALUES (1), (2)');
        $ruleMapper = new ReflectionClass(NgsRuleMapper::class)->newInstanceWithoutConstructor();
        $ruleMapper->dbms = $db;
        expect($ruleMapper->getRulesByIds([]) === [], 'Empty rule list should return no rows');
        expect($ruleMapper->deleteByPKs([1]) === 1, 'Rule deletion failed with native prepares');
        expect((int) $db->query('SELECT id FROM ngs_rules')->fetchColumn() === 2, 'Rule deletion changed an unrelated row');
        echo "Disposable MariaDB SQL checks passed.\n";
    }

    $mapper->writes = [];
    expect($mapper->deleteItemsByIds(['keep-b']), 'Bound item deletion failed');
    expect(count($mapper->writes) === 2, 'Soft deletion skipped a stage');
    foreach ($mapper->writes as [$sql, $bindings]) {
        expect($bindings === ['keep-b'] && substr_count($sql, '?') === 1 && !str_contains($sql, 'keep-b'), 'Item ID appeared in SQL text');
    }
}
