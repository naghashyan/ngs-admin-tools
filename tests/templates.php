<?php

declare(strict_types=1);

use ngs\AdminTools\dal\dto\AbstractCmsDto;
use ngs\AdminTools\dal\dto\TranslationDto;
use ngs\AdminTools\dal\mappers\TranslationMapper;
use ngs\AdminTools\managers\LanguageManager;
use ngs\AdminTools\templater\NgsSmartyTemplater;
use ngs\security\users\AbstractNgsUser;

function checkTemplateRendering(NgsSmartyTemplater $smarty): void
{
    $languageManager = new class extends LanguageManager {
        public function getLanguagesList(): array
        {
            return [7 => ['name' => 'French "Canada"', 'code' => 'fr']];
        }
    };
    $translations = new class extends TranslationMapper {
        public array $lookups = [];

        public function __construct() {}

        public function getItemsAllTranslations(int $dataKey, string $dataType): array
        {
            $this->lookups[] = [$dataType, $dataKey];
            $dto = new TranslationDto();
            $dto->setLanguageId(7);
            $dto->setName('French');
            $dto->setTranslation(json_encode([
                'name' => 'Translation ' . $dataKey . ' & "quotes"',
                'description' => '<p>Translated ' . $dataKey . '</p>',
            ], JSON_THROW_ON_ERROR));
            return [$dto];
        }
    };
    new ReflectionProperty(LanguageManager::class, 'instance')->setValue(null, $languageManager);
    new ReflectionProperty(TranslationMapper::class, 'instance')->setValue(null, $translations);

    $first = new class extends AbstractCmsDto {
        protected string $tableName = 'template_fixture';
        protected array $mapArray = ['name' => ['translatable' => true], 'description' => ['translatable' => true]];

        public function getId(): int { return 11; }
        public function getName(): string { return 'Ada & "Grace"'; }
        public function getDescription(): string { return '<p>Literal rich text</p>'; }
        public function hasReadAccess($fieldName, ?AbstractNgsUser $user = null): bool { return true; }
        public function hasWriteAccess($fieldName, ?AbstractNgsUser $user = null): bool { return $fieldName !== 'description'; }
    };
    $second = new class extends AbstractCmsDto {
        protected string $tableName = 'template_fixture';
        protected array $mapArray = ['name' => ['translatable' => true]];

        public function getId(): int { return 22; }
        public function getName(): string { return 'Second record'; }
        public function hasReadAccess($fieldName, ?AbstractNgsUser $user = null): bool { return true; }
        public function hasWriteAccess($fieldName, ?AbstractNgsUser $user = null): bool { return true; }
    };

    $smarty->assign('first', $first);
    $smarty->assign('second', $second);
    $smarty->assign('options', [
        ['id' => 'Ada & "Grace"', 'value' => 'Design <draft>'],
        ['id' => 'other', 'value' => 'Other'],
    ]);
    $html = $smarty->fetch(<<<'SMARTY'
string:{ngsFormWithoutContent dto=$first}
    {ngsText name='name' attributes_for_input_tag=['data-label' => 'A "quoted" label']}
    {ngsLongText name='description'}
    {ngsSelect name='name' possible_values=$options}
    {ngsFormWithoutContent dto=$second}{ngsText name='name'}{/ngsFormWithoutContent}
    {ngsHidden name='name'}
{/ngsFormWithoutContent}
{ngsTabbedForm dto=$second}{/ngsTabbedForm}
SMARTY);
    expect(str_contains($html, 'value="Ada &amp; &quot;Grace&quot;"'), 'Field did not escape the stored value');
    expect(str_contains($html, 'data-label="A &quot;quoted&quot; label"'), 'Dynamic field attribute was not escaped');
    expect(str_contains($html, '&lt;p&gt;Literal rich text&lt;/p&gt;'), 'Rich text did not remain editable as textarea content');
    expect(str_contains($html, 'data-view-mode="1"'), 'Long text ignored field write permission');
    expect(str_contains($html, '&lt;p&gt;Translated 11&lt;/p&gt;'), 'Translated rich text did not remain textarea content');
    expect(str_contains($html, 'Translation 11 &amp; &quot;quotes&quot;') && str_contains($html, 'Translation 22 &amp; &quot;quotes&quot;'), 'Translations crossed record boundaries');
    expect(str_contains($html, '<option selected value="Ada &amp; &quot;Grace&quot;">Design &lt;draft&gt;</option>'), 'Select option value, label, or selected state changed');
    expect(str_contains($html, '<input type="hidden" name="name" value="Ada &amp; &quot;Grace&quot;">'), 'Nested block did not restore its parent DTO');
    expect($smarty->getVariables() === [], 'Closed or empty blocks left state in the templater');
    expect($translations->lookups === [['template_fixture', 11], ['template_fixture', 22]], 'Translation cache missed or reused the wrong record');

    $smarty->assign('ns', [
        'cmsUUID' => 'test-modal',
        'sectionName' => 'Research & "Design"',
        'inc' => [],
    ]);
    $html = $smarty->fetch('main_modal.tpl');
    expect(str_contains($html, 'title="Add new Research &amp; &quot;Design&quot;"'), 'Bundled modal template did not escape its title');

    $smarty->assign('ns', [
        'itemType' => 'template_fixture',
        'favoriteFilter' => null,
        'favoriteFilters' => [],
        'visibleFields' => ['getName' => ['data_field_name' => 'name', 'sortable' => true, 'display_name' => 'Name']],
        'sortingParam' => ['name' => 'asc'],
        'actions' => [],
        'itemDtos' => [$first],
    ]);
    $html = $smarty->fetch('string:{extends file="list.tpl"}{block name="cms-list-pagination"}{/block}');
    expect(str_contains($html, 'Ada &amp; &quot;Grace&quot;'), 'Bundled list did not escape DTO text');
    expect(str_contains($html, 'data-im-sorting="name"') && str_contains($html, '${name}'), 'List refactoring lost sorting or row-template hooks');

    $smarty->assign('ns', [
        'page' => 2, 'pStart' => 0, 'pEnd' => 3, 'pageCount' => 3, 'limit' => 10,
        'itemsCount' => 21, 'itemsPerPageOptions' => [10, 25, 50],
    ]);
    $html = $smarty->fetch('util/paging_box.tpl');
    expect(str_contains($html, 'aria-current="page">2') && str_contains($html, 'aria-label="Next page"'), 'Pagination lost current-page or navigation labels');
}
