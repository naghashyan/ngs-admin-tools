<?php
/**
 * MainParamsBin class provides setter/getter,
 * for working sending params between loads<----> managers <---->mapper
 *
 * @author Levon Naghashyan
 * @site https://naghashyan.com
 * @mail levon@naghashyan.com
 * @year 2019
 * @package ngs.AdminTools.dal.binparams
 * @version 1.0.0
 */

namespace ngs\AdminTools\dal\binparams;

use ngs\AdminTools\dal\dto\AbstractCmsDto;
use ngs\exceptions\DebugException;
use ngs\AdminTools\util\Sql;

class NgsCmsParamsBin
{

    private static $epsilion = 0.001;

    private $userId = null;
    private $languageId = null;
    private $select = "";
    private $sortBy = "id";
    private $orderBy = "DESC";
    private $offset = 0;
    private $limit = 350;
    private $page = 1;
    private $itemId = null;
    private $position = null;
    private $groupBy = null;
    private $itemType = null;
    private $returnItemsCount = null;
    private $joinCondition = "";
    private $whereCondition = [];
    private $customField = "*";
    private $customFields = [];
    private $searchKey = "";
    private $tableName = '';
    private $filterData = null;
    private $version = 1;

    /**
     * @param int $userId
     * the userId to set
     */
    public function setUserId($userId)
    {
        $this->userId = $userId;
    }

    /**
     * @return int userId
     */
    public function getUserId()
    {
        return $this->userId;
    }

    /**
     * @param string $orderBy
     * the orderBy to set
     */
    public function setOrderBy($orderBy)
    {
        $direction = is_string($orderBy) ? strtoupper($orderBy) : '';
        $this->orderBy = $direction === 'ASC' ? 'ASC' : 'DESC';
    }

    /**
     * @return string orderBy
     */
    public function getOrderBy()
    {
        return $this->orderBy;
    }

    /**
     * @param string $sortBy
     * the sortBy to set
     */
    public function setSortBy($sortBy)
    {
        // SQL identifiers cannot be bound as parameters. Accept column and table.column.
        $this->sortBy = Sql::isIdentifier($sortBy)
            ? $sortBy
            : 'id';
    }

    /**
     * @return string sortBy
     */
    public function getSortBy()
    {
        return $this->sortBy;
    }

    /**
     * @param int $offset
     * the offset to set
     */
    public function setOffset($offset)
    {
        $this->offset = $offset;
    }

    /**
     * @return int offset
     */
    public function getOffset()
    {
        return $this->offset;
    }

    /**
     * @param int $limit
     * the limit to set
     */
    public function setLimit($limit)
    {
        $this->limit = $limit;
    }

    /**
     * @return int limit
     */
    public function getLimit()
    {
        return $this->limit;
    }

    /**
     * @param int $page
     * the limit to set
     */
    public function setPage($page)
    {
        $this->page = $page;
    }

    /**
     * @return int page
     */
    public function getPage()
    {
        return $this->page;
    }


    /**
     * @param string $itemType
     * the itemId to set
     */
    public function setItemType($itemType)
    {
        $this->itemType = $itemType;
    }

    /**
     * @return string $itemType
     */
    public function getItemType()
    {
        return $this->itemType;
    }

    /**
     * @param int $itemId
     * the itemId to set
     */
    public function setItemId($itemId)
    {
        $this->itemId = $itemId;
    }

    /**
     * @return int itemId
     */
    public function getItemId()
    {
        return $this->itemId;
    }


    /**
     * @param int $position
     * the trackId to set
     */
    public function setPosition($position)
    {
        $this->position = $position;
    }

    /**
     * @return int $position
     */
    public function getPosition()
    {
        return $this->position;
    }

    /**
     * @param $groupBy
     * the groupBy to set
     */
    public function setGroupBy($groupBy)
    {
        $this->groupBy = $groupBy;
    }

    /**
     * @return string groupBy
     */
    public function getGroupBy()
    {
        return $this->groupBy;
    }

    /**
     * @param bool $returnItemsCount
     * the returnItemsCount to set
     */
    public function setReturnItemsCount($returnItemsCount)
    {
        $this->returnItemsCount = $returnItemsCount;
    }

    /**
     * @return bool returnItemsCount
     */
    public function getReturnItemsCount()
    {
        return $this->returnItemsCount;
    }

    /**
     * @param string $customField
     * the customField to set
     */
    public function setCustomField($customField)
    {
        $this->customField = $customField;
    }

    /**
     * @return string customField
     */
    public function getCustomField()
    {
        return $this->customField;
    }

    /**
     * @param string $customField
     * the customField to set
     */
    public function setCustomFields($customField)
    {
        $this->customFields[] = $customField;
    }

    /**
     * @return  array customField
     */
    public function getCustomFields()
    {
        if (count($this->customFields) == 0) {
            return ["*"];
        }
        return $this->customFields;
    }

    /**
     * @param bool $includeFavorite
     * the $includeFavorite to set
     */
    public function setIncludeFavorites($includeFavorite)
    {
        $this->includeFavorite = $includeFavorite;
    }

    /**
     * @return bool $includeFavorite
     */
    public function getIncludeFavorites()
    {
        return $this->includeFavorite;
    }

    /**
     * @param string $searchKey
     * the $searchKey to set
     */
    public function setSearchKey($searchKey)
    {
        $this->searchKey = $searchKey;
    }

    /**
     * @return string $searchKey
     */
    public function getSearchKey()
    {
        return $this->searchKey;
    }

    /**
     * @return null
     */
    public function getLanguageId()
    {
        return $this->languageId;
    }

    /**
     * @param null $languageId
     */
    public function setLanguageId($languageId): void
    {
        $this->languageId = $languageId;
    }

    /**
     * @return string
     */
    public function getSelect(): string
    {
        return $this->select;
    }

    /**
     * @param string $select
     */
    public function setSelect(string $select): void
    {
        $this->select = $select;
    }

    /**
     * @return string
     */
    public function getJoinCondition(): string
    {
        return $this->joinCondition;
    }

    /**
     * @param string $joinCondition
     */
    public function setJoinCondition(string $joinCondition): void
    {
        $this->joinCondition = $joinCondition;
    }

    /**
     * @return string
     */
    public function getTableName(): string
    {
        return $this->tableName;
    }

    /**
     * @param string $tableName
     */
    public function setTableName(string $tableName): void
    {
        $this->tableName = $tableName;
    }


    /**
     * @return array
     */
    public function getWhereCondition(): array
    {
        if ($this->getVersion() == 2) {
            $params = [];
            $condition = $this->getWhereConditionFromFilter(null, null, $params);
            return [
                'condition' => $condition === '' ? '' : 'WHERE ' . $condition,
                'params' => $params
            ];
        }
        if (count($this->whereCondition) === 0) {
            return [
                'condition' => '',
                'params' => []
            ];
        }
        $params = [];
        $whereConditionSql = 'WHERE ';
        $operator = ' ';
       
        foreach ($this->whereCondition as $group => $value) {
            $whereConditionGeoupOperator = '(';

            foreach ($value as $key => $queryData) {

                if ($key > 0) {
                    $whereConditionGeoupOperator = '';
                }
                $value = $queryData['value'];
                $comparison = $queryData['comparison'];
                if ($comparison === 'is null' || $comparison === 'is not null') {
                    $condition = strtoupper($comparison);
                } elseif ($comparison === 'in' || $comparison === 'not_in') {
                    $list = trim($value);
                    if (str_starts_with($list, '(') && str_ends_with($list, ')')) {
                        $list = substr($list, 1, -1);
                    }
                    $values = trim($list) === '' ? [] : array_map('trim', explode(',', $list));
                    $condition = ($comparison === 'in' ? 'IN' : 'NOT IN') . ' (' . Sql::bindList($values, $params) . ')';
                } else {
                    $condition = match ($comparison) {
                        'begins_width' => 'LIKE',
                        'ends_width' => 'LIKE',
                        'not_like' => 'NOT LIKE',
                        default => strtoupper($comparison),
                    };
                    $params[] = match ($comparison) {
                        'begins_width' => $value . '%',
                        'ends_width' => '%' . $value,
                        default => $value,
                    };
                    $condition .= ' ?';
                }
                $whereConditionSql .= $operator . $whereConditionGeoupOperator . $queryData['field'] . ' ' . $condition;
                $operator = ' ' . $queryData['operator'] . ' ';
            }

            $whereConditionSql .= ')';
        }

        return [
            'condition' => $whereConditionSql,
            'params' => $params
        ];
    }

    private $defaultOperators = ['and' => true, 'or' => true, 'not' => true];
    private $defaultComparisons = ['=' => true, '<>' => true, '!=' => true, '>' => true, '>=' => true, '<' => true,
        '<=' => true, 'is null' => true, 'is not null' => true, 'like' => true, 'not_like' => true, 'exists' => true,
        'in' => true, 'not_in' => true, 'not' => true, 'begins_width' => true, 'ends_width' => true];


    /**
     *
     * set where condition
     *
     * @param array $fieldArr ['dto'=>AbstractCmsDto, 'field'=>string]
     * @param string $value
     * @param string $operator acceptable Operators and, or, not
     * @param string $comparison acceptable Comparisons =, <>, !=, >, >=, <, <=, is null, is not null,like, exists, in, not
     */
    public function setWhereCondition(array $fieldArr, string $value, string $operator, string $comparison, string $group = '00'): void
    {
        if (!isset($this->defaultOperators[strtolower($operator)])) {
            throw new DebugException('please use and, or, not Operators');
        }
        if (!isset($this->defaultComparisons[strtolower($comparison)])) {
            throw new DebugException('please use ' . implode(',', array_keys($this->defaultComparisons)) . ' Comparisons');
        }
        if (!isset($fieldArr['dto']) || !isset($fieldArr['field'])) {
            throw new DebugException('please correct fieldArr');
        }
        if (!$fieldArr['dto']->isExistField($fieldArr['field'])) {
            throw new DebugException($fieldArr['field'] . ' fieald not exist in dto');
        }
        $table = trim(Sql::identifier($fieldArr['dto']->getTableName(), false), '`');
        $column = trim(Sql::identifier($fieldArr['field'], false), '`');
        $field = '`' . $table . '`.`' . $column . '`';
        $comparison = strtolower($comparison);
        $operator = strtolower($operator);
        $this->whereCondition[$group][] = ['field' => $field, 'value' => $value, 'operator' => $operator, 'comparison' => $comparison];
    }

    /**
     * @param string $whereCondition
     */
    public function setWhereOrCondition(array $fieldArr, string $value, string $comparison = '=', string $group = '00'): void
    {
        $this->setWhereCondition($fieldArr, $value, 'or', $comparison, $group);
    }

    /**
     * @param string $key
     */
    public function setWhereAndCondition(array $fieldArr, $value, $comparison = '=', string $group = '00'): void
    {
        if ($this->getVersion() == 2) {
            $filter = $this->filterData['filter'] ?? [];
            if (array_is_list($filter)) {
                $this->filterData['filter'] = ['and' => $filter];
            }
            $this->filterData['filter']['and'] ??= [];
            $comparison = $comparison === '=' ? 'equal' : 'not_equal';
            $this->filterData['filter']['and'][] = [
                'fieldName' => $fieldArr['field'],
                'conditionType' => $fieldArr['conditionType'],
                'conditionValue' => $comparison,
                'searchValue' => $value,
                'tableName' => isset($fieldArr['table']) ? $fieldArr['table'] : $fieldArr['dto']->getTableName()
            ];
        } else {
            $this->setWhereCondition($fieldArr, $value, 'and', $comparison, $group);
        }
    }


    public function setFilter(array $filter)
    {
        $this->filterData = $filter;
    }

    public function getFilter(): ?array
    {
        return $this->filterData;
    }


    public function getWhereConditionFromFilter($filter, $operator, array &$params)
    {
        $parts = [];
        if ($filter === null) {
            $filter = $this->filterData['filter'] ?? [];
            $search = $this->getSearchCondition($this->filterData['search'] ?? null, $params);
            if ($search !== '') {
                $parts[] = $search;
            }
        }

        $condition = $this->compileFilter($filter, strtolower($operator ?? 'and'), $params);
        if ($condition !== '') {
            $parts[] = $condition;
        }
        return implode(' AND ', $parts);
    }

    /** Preserve nested boolean groups, including constraints added by bulk actions. */
    private function compileFilter(array $filter, string $operator, array &$params): string
    {
        if (!in_array($operator, ['and', 'or'], true)) {
            throw new \InvalidArgumentException('Invalid filter operator');
        }
        $parts = [];
        if (array_key_exists('and', $filter) || array_key_exists('or', $filter)) {
            if (array_diff_key($filter, ['and' => true, 'or' => true]) !== []) {
                throw new \InvalidArgumentException('Invalid filter group');
            }
            foreach (['or', 'and'] as $group) {
                if (array_key_exists($group, $filter)) {
                    $condition = $this->compileFilter($filter[$group], $group, $params);
                    if ($condition !== '') {
                        $parts[] = $condition;
                    }
                }
            }
            $operator = 'and';
        } else {
            if (!array_is_list($filter)) {
                throw new \InvalidArgumentException('Invalid filter list');
            }
            foreach ($filter as $item) {
                if (!is_array($item)) {
                    throw new \InvalidArgumentException('Invalid filter item');
                }
                if (array_key_exists('or', $item) || array_key_exists('and', $item)) {
                    $condition = $this->compileFilter($item, $operator, $params);
                    if ($condition !== '') {
                        $parts[] = $condition;
                    }
                } else {
                    $parts[] = $this->compileFilterItem($item, $params);
                }
            }
        }
        return $parts ? '(' . implode(' ' . strtoupper($operator) . ' ', $parts) . ')' : '';
    }

    private function compileFilterItem(array $item, array &$params): string
    {
        $field = Sql::identifier($item['fieldName'] ?? null);
        $map = ($this->filterData['dto'] ?? null)?->getCmsMapArray() ?? [];

        // The caller supplies the base table. A per-item table, when present, is an identifier.
        if (array_key_exists('tableName', $item)) {
            Sql::identifier($item['tableName'], false);
        }
        if (!str_contains($field, '.') && empty($map[$field]['from_other_table'])) {
            $table = $item['tableName'] ?? $this->filterData['table'] ?? null;
            if ($table !== null && $table !== '') {
                $field = Sql::identifier($table, false) . '.' . $field;
            }
        }
        $item['fieldName'] = $field;
        $type = $item['conditionType'] ?? null;
        $value = $item['searchValue'] ?? null;
        if ($type === 'number') {
            $suffix = $this->getConditionAndSearchValueForNumberField($field, $item, $params);
            return '(' . $field . $suffix . ')';
        }

        $condition = $this->getConditionByType($item);
        if ($condition === null) {
            throw new \InvalidArgumentException('Invalid filter comparison');
        }
        $expression = $this->getFieldName($item) . $condition;
        if ($type === 'select' && in_array($value, ['is_null', 'is_not_null'], true)) {
            return $expression;
        }

        return $expression . $this->getSearchValueByType($item, $params);
    }


    /**
     * number comparisons are not always correct because of float numbers
     * @param string $fieldName
     * @param $filterItem
     * @param array $params
     * @return string
     */
    private function getConditionAndSearchValueForNumberField(string $fieldName, $filterItem, array &$params)
    {
        $value = $filterItem['searchValue'] ?? null;
        if (!is_numeric($value) || !is_finite((float) $value)) {
            throw new \InvalidArgumentException('Invalid numeric filter value');
        }
        switch ($filterItem['conditionValue'] ?? null) {
            case 'equal' :
                if (preg_match('/(?:^|[._])`?id`?$/i', $fieldName)) {
                    $params[] = $filterItem['searchValue'];
                    return ' = ? ';
                }
                $params[] = $filterItem['searchValue'] - self::$epsilion;
                $params[] = $filterItem['searchValue'] + self::$epsilion;
                return ' > ? AND ' . $fieldName . ' < ? ';
            case 'not_equal':
                if (preg_match('/(?:^|[._])`?id`?$/i', $fieldName)) {
                    $params[] = $value;
                    return ' != ?';
                }
                $params[] = $value - self::$epsilion;
                $params[] = $value + self::$epsilion;
                return ' <= ? OR ' . $fieldName . ' >= ?';
            case 'greater' :
                $params[] = $filterItem['searchValue'];
                return ' - ' . self::$epsilion . ' > ? ';
            case 'less' :
                $params[] = $filterItem['searchValue'];
                return ' + ' . self::$epsilion . ' < ? ';
            case 'greater_or_equal' :
                $params[] = $filterItem['searchValue'];
                $params[] = $filterItem['searchValue'] - self::$epsilion;
                $params[] = $filterItem['searchValue'] + self::$epsilion;
                return ' - ' . self::$epsilion . ' > ? OR (' . $fieldName . ' > ? AND ' . $fieldName . ' < ? ) ';
            case 'less_or_equal' :
                $params[] = $filterItem['searchValue'];
                $params[] = $filterItem['searchValue'] - self::$epsilion;
                $params[] = $filterItem['searchValue'] + self::$epsilion;
                return ' + ' . self::$epsilion . ' < ? OR (' . $fieldName . ' > ? AND ' . $fieldName . ' < ? ) ';
            default:
                throw new \InvalidArgumentException('Invalid numeric comparison');
        }
    }


    /**
     * creates search condition
     *
     * @param $search
     * @param array $params
     * @return string
     */
    private function getSearchCondition($search, array &$params)
    {
        $searchResult = '';
        if (!empty($search['searchableFields']) && !empty($search['searchKeys'])) {
            $searchResult .= '(';
            $searchDelim = '';
            foreach ($search['searchKeys'] as $searchKey) {
                foreach ($search['searchableFields'] as $searchableField) {
                    $searchResult .= $searchDelim;
                    $field = is_array($searchableField) ? ($searchableField['field'] ?? null) : $searchableField;
                    $fullMatch = is_array($searchableField) && !empty($searchableField['fullMatch']);
                    if (!is_scalar($searchKey)) {
                        throw new \InvalidArgumentException('Invalid search value');
                    }
                    $searchResult .= Sql::identifier($field) . ($fullMatch ? ' = ? ' : ' LIKE ? ');
                    $params[] = $fullMatch ? $searchKey : '%' . $searchKey . '%';
                    if (!$searchDelim) {
                        $searchDelim = ' OR ';
                    }
                }
            }
            $searchResult .= ')';
        }

        return $searchResult;
    }

    /**
     * get field name
     *
     * @param $filterItem
     * @return mixed
     */
    private function getFieldName($filterItem)
    {
        if ($filterItem['conditionType'] === 'date' && ($filterItem['conditionValue'] ?? null) === 'equal') {
            return "SUBSTRING(" . $filterItem['fieldName'] . ", 1, 10)"; //only date part
        }
        return $filterItem['fieldName'];
    }


    /**
     * @param $filterItem
     * @return null|string
     */
    private function getConditionByType($filterItem)
    {
        $condition = null;
        $type = $filterItem['conditionType'] ?? null;
        $comparison = $filterItem['conditionValue'] ?? null;
        $value = $filterItem['searchValue'] ?? null;
        if ($type === 'select' && in_array($value, ['is_null', 'is_not_null'], true)) {
            $isNull = ($value === 'is_null') !== ($comparison === 'not_equal');
            return $isNull ? ' IS NULL' : ' IS NOT NULL';
        }
        if ($type == 'text') {
            if ($comparison === 'equal') {
                $condition = ' =';
            } else if ($comparison === 'not_equal') {
                $condition = ' !=';
            } else if ($comparison === 'like' ||  $comparison === 'begins_width' || $comparison === 'ends_width' ) {
                $condition = ' LIKE';
            } else if ($comparison === 'not_like') {
                $condition = ' NOT LIKE';
            }
        } else if ($type == 'date') {
            if ($comparison === 'equal') {
                $condition = ' =';
            } else if ($comparison === 'not_equal') {
                $condition = ' !=';
            } else if ($comparison === 'greater') {
                $condition = ' >';
            } else if ($comparison === 'greater_or_equal') {
                $condition = ' >=';
            } else if ($comparison === 'less') {
                $condition = ' <';
            } else if ($comparison === 'less_or_equal') {
                $condition = ' <=';
            }
        } else if ($type === 'checkbox' || $type === 'select') {
            if ($comparison === null || $comparison === 'equal') {
                $condition = ' =';
            } else {
                $condition = ' !=';
            }

        } else if ($type === 'in') {
            $condition = ' IN';
        } else if ($type === 'not_in') {
            $condition = ' NOT IN';
        }

        return $condition;
    }


    /**
     * @param $filterItem
     * @param array $params
     *
     * @return string
     */
    private function getSearchValueByType($filterItem, array &$params)
    {
        $searchValue = $filterItem['searchValue'] ?? null;
        if (in_array($filterItem['conditionType'], ['in', 'not_in'], true)) {
            $values = is_array($searchValue) ? $searchValue : [$searchValue];
            return ' (' . Sql::bindList($values, $params) . ')';
        }
        if (!is_scalar($searchValue)) {
            throw new \InvalidArgumentException('Invalid filter value');
        }

        if (isset($filterItem['conditionValue']) && ($filterItem['conditionValue'] === 'like' || $filterItem['conditionValue'] === 'not_like')) {
            $params[] = "%" . $searchValue . "%";
        } elseif (isset($filterItem['conditionValue']) && ($filterItem['conditionValue'] === 'begins_width')) {
            $params[] = $searchValue . "%";
        } elseif (isset($filterItem['conditionValue']) && ($filterItem['conditionValue'] === 'ends_width')) {
            $params[] = "%" . $searchValue;
        } else {
            $params[] = $searchValue;
        }
        return ' ? ';
    }


    /**
     * @param $version
     */
    public function setVersion($version)
    {
        $this->version = $version;
    }


    /**
     * @return int
     */
    public function getVersion()
    {
        return $this->version;
    }

}
