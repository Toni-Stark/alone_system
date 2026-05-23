<?php

namespace app\common\helpers\rbac;

class TreeHelper
{
    public static function buildDepartmentTree(array $departments, $rootPid = 0): array
    {
        return self::buildPidTree($departments, 'id', 'pid', $rootPid);
    }

    public static function buildRoleTree(array $roles, $rootPid = 0): array
    {
        return self::buildPidTree($roles, 'id', 'pid', $rootPid);
    }

    public static function buildActionTree(array $actions): array
    {
        self::sortRows($actions, ['level1_weight', 'level2_weight', 'weight', 'id']);

        $level1Map = [];
        foreach ($actions as $action) {
            if (!is_array($action)) {
                continue;
            }

            $level1Name = self::stringValue($action['level1_name'] ?? '');
            $level2Name = self::stringValue($action['level2_name'] ?? '');

            if ($level1Name === '') {
                $level1Name = '未分组';
            }
            if ($level2Name === '') {
                $level2Name = '未分组';
            }

            if (!isset($level1Map[$level1Name])) {
                $level1Map[$level1Name] = [
                    'name' => $level1Name,
                    'label' => $level1Name,
                    'weight' => self::intValue($action['level1_weight'] ?? 0),
                    'children' => [],
                    '_level2_map' => [],
                ];
            }

            if (!isset($level1Map[$level1Name]['_level2_map'][$level2Name])) {
                $level1Map[$level1Name]['_level2_map'][$level2Name] = [
                    'name' => $level2Name,
                    'label' => $level2Name,
                    'weight' => self::intValue($action['level2_weight'] ?? 0),
                    'children' => [],
                ];
            }

            $level1Map[$level1Name]['_level2_map'][$level2Name]['children'][] = $action;
        }

        $tree = [];
        foreach ($level1Map as $level1Node) {
            foreach ($level1Node['_level2_map'] as $level2Node) {
                $level1Node['children'][] = $level2Node;
            }

            unset($level1Node['_level2_map']);
            $tree[] = $level1Node;
        }

        return $tree;
    }

    private static function buildPidTree(array $rows, string $idField, string $pidField, $rootPid): array
    {
        self::sortRows($rows, ['weight', 'sort', 'id']);

        $childrenByPid = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !array_key_exists($idField, $row)) {
                continue;
            }

            $pid = self::keyValue($row[$pidField] ?? 0);
            $row['children'] = [];
            $childrenByPid[$pid][] = $row;
        }

        return self::appendChildren($childrenByPid, self::keyValue($rootPid));
    }

    private static function appendChildren(array $childrenByPid, string $pid): array
    {
        $tree = [];
        foreach ($childrenByPid[$pid] ?? [] as $row) {
            $id = self::keyValue($row['id']);
            $row['children'] = self::appendChildren($childrenByPid, $id);
            $tree[] = $row;
        }

        return $tree;
    }

    private static function sortRows(array &$rows, array $fields): void
    {
        usort($rows, static function ($left, $right) use ($fields) {
            foreach ($fields as $field) {
                $leftValue = $left[$field] ?? 0;
                $rightValue = $right[$field] ?? 0;

                if ($leftValue == $rightValue) {
                    continue;
                }

                return $leftValue <=> $rightValue;
            }

            return 0;
        });
    }

    private static function keyValue($value): string
    {
        return (string)$value;
    }

    private static function intValue($value): int
    {
        return (int)$value;
    }

    private static function stringValue($value): string
    {
        return trim((string)$value);
    }
}
