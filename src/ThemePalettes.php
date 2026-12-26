<?php

namespace Aura\Base;

/**
 * The color palettes of the admin theme, as hex. ThemeTokens turns them into the RGB channels of the
 * --primary-* and --gray-* variables. A palette's name is stored in the settings, so its shades never change
 * and no name is ever removed.
 */
final class ThemePalettes
{
    /** Gray palettes: name => the 12 shades. */
    public const GRAY = [
        'slate' => ['#fcfcfd', '#f9fafb', '#f3f4f6', '#e5e7eb', '#d1d5db', '#9ca3af', '#6b7280', '#4b5563', '#334155', '#1e293b', '#0f172a', '#020617'],
        'dark-slate' => ['#fbfbfc', '#f5f6f7', '#eff0f2', '#e2e4e8', '#c9cdd3', '#949ba7', '#5d6472', '#3d4755', '#283548', '#141e2f', '#0a1122', '#010413'],
        'blackout' => ['#fcfcfd', '#f9fafb', '#f3f4f6', '#e5e7eb', '#d1d5db', '#9ca3af', '#4b5563', '#374151', '#111827', '#000000', '#000000', '#000000'],
        'obsidian' => ['#f6f5f7', '#ecebee', '#dddcdf', '#c9c8cc', '#abaaaf', '#838288', '#5b5a61', '#3d3c43', '#29282f', '#1a1920', '#100f16', '#0b0a11'],
        'amethyst' => ['#fcfbfd', '#f9f8fb', '#f3f1f6', '#e5e2eb', '#d1cbdb', '#9c94af', '#6b6480', '#4b4763', '#333355', '#1e1e3b', '#0f0f2a', '#020217'],
        'opal' => ['#fcfdfe', '#f8fafc', '#f1f5f9', '#e2e8f0', '#cbd5e1', '#94a3b8', '#64748b', '#475569', '#334155', '#1e293b', '#0f172a', '#080f20'],
        'gray' => ['#fafafa', '#f9fafb', '#f3f4f6', '#e5e7eb', '#d1d5db', '#9ca3af', '#6b7280', '#4b5563', '#374151', '#1f2937', '#111827', '#080f1d'],
        'zinc' => ['#f9fafb', '#fafafa', '#f4f4f5', '#e4e4e7', '#d4d4d8', '#a1a1aa', '#71717a', '#52525b', '#3f3f46', '#27272a', '#18181b', '#0e0e11'],
        'neutral' => ['#fdfdfd', '#fafafa', '#f5f5f5', '#e5e5e5', '#d4d4d4', '#a3a3a3', '#737373', '#525252', '#404040', '#262626', '#171717', '#0d0d0d'],
        'stone' => ['#fdfdfc', '#fafaf9', '#f5f5f4', '#e7e5e4', '#d6d3d1', '#a8a29e', '#78716c', '#57534e', '#44403c', '#292524', '#1c1917', '#0c0a09'],
        'sandstone' => ['#fcfbfa', '#f9f7f5', '#f3efeb', '#e5ddd7', '#d1c5bc', '#9c8c80', '#6b5b4f', '#4b3e34', '#332820', '#1e1610', '#0f0a06', '#020100'],
        'rose-quartz' => ['#fcfafa', '#f9f5f5', '#f3eced', '#e5dbdd', '#d1c4c7', '#9c8c90', '#6b5f63', '#4b4246', '#332d31', '#1e1b1e', '#0f0d0f', '#020102'],
        'olive' => ['#fbfcf9', '#f7f9f3', '#eff2e9', '#e2e7d9', '#d0d7c3', '#b1baa0', '#8f997c', '#5e6752', '#414b37', '#303828', '#1e2014', '#0e100a'],
        'smaragd' => ['#fcfffd', '#f2f7f3', '#dfece1', '#c2d6c6', '#9eb7a6', '#869c8d', '#56715f', '#42574a', '#323f37', '#28302d', '#1e201f', '#131414'],
    ];

    /** Primary palettes: name => the 12 shades. */
    public const PRIMARY = [
        'aura-indigo' => ['#f5f7ff', '#eef2ff', '#e0e7ff', '#c7d2fe', '#a5b4fc', '#818cf8', '#6366f1', '#4f46e5', '#4338ca', '#3730a3', '#312e81', '#1e1b4b'],
        'aura' => ['#fbfeff', '#f0f4fe', '#e0eafd', '#c2d5fb', '#95b5f9', '#6894f6', '#3c73f2', '#1f55e9', '#1643d7', '#1236b9', '#0e2a96', '#081c6b'],
        'red' => ['#fef2f2', '#fee2e2', '#fecdcd', '#fcbbbb', '#fca5a5', '#f87171', '#ef4444', '#dc2626', '#b91c1c', '#991b1b', '#7f1d1d', '#450a0a'],
        'orange' => ['#fff7ed', '#ffedd5', '#fed7aa', '#fdba74', '#fb923c', '#f97316', '#ea580c', '#c2410c', '#9a3412', '#7c2d12', '#652b12', '#59270e'],
        'amber' => ['#fffbeb', '#fef3c7', '#fde68a', '#fccd4d', '#fbbf24', '#f59e0b', '#d97706', '#b45309', '#92400e', '#78350f', '#633112', '#562a10'],
        'yellow' => ['#fffee8', '#fef9c3', '#fef08a', '#fdd047', '#facc15', '#eab008', '#ca8a04', '#a16207', '#854d0e', '#713f12', '#653610', '#5d310f'],
        'lime' => ['#f7fee7', '#ecfccb', '#d9f99d', '#bef264', '#a3e635', '#84cc16', '#65a30d', '#4d7c0f', '#3f6212', '#365314', '#2f4b12', '#284310'],
        'forest-green' => ['#f2fff4', '#e6ffe9', '#c7f5cd', '#9de3a7', '#73cc7f', '#50b25b', '#36943f', '#26782e', '#1d5f24', '#184d1e', '#144019', '#0e3012'],
        'green' => ['#f0fdf4', '#ecfcf0', '#dcfae5', '#bbf7d0', '#86efac', '#4ade80', '#22c55e', '#16a34a', '#15803d', '#166534', '#14532d', '#052e16'],
        'emerald' => ['#f0fdf8', '#ecfdf5', '#d1fae5', '#a7f3d0', '#6ee7b7', '#34d399', '#10b981', '#059669', '#047857', '#065f46', '#064e3b', '#022c22'],
        'mountain-meadow' => ['#f0fdfa', '#e0fbf6', '#ccf8f0', '#99f1df', '#5ee4cc', '#2dd4b6', '#12ba9f', '#0da28b', '#0f8774', '#116c5d', '#145448', '#114138'],
        'teal' => ['#f0fdfa', '#ccfbf1', '#99f6e4', '#5eead4', '#2dd4bf', '#14b8a6', '#0d9488', '#0f766e', '#115e59', '#134e4a', '#113f3d', '#0a2928'],
        'ocean-breeze' => ['#ecfeff', '#e0f7fa', '#c6edf2', '#a5e0e9', '#7dcedb', '#57b5c7', '#369ab1', '#22839c', '#166b85', '#0f556e', '#0b465e', '#07364b'],
        'cyan' => ['#ecfeff', '#cffafe', '#a5f3fc', '#67e8f9', '#22d3ee', '#06b6d4', '#0891b2', '#0e7490', '#155e75', '#164e63', '#164157', '#0f2d3c'],
        'sky' => ['#f0f9ff', '#e0f2fe', '#bae6fd', '#7dd3fc', '#38bdf8', '#0ea5e9', '#0284c7', '#0369a1', '#075985', '#0c4a6e', '#082f49', '#051e34'],
        'blue' => ['#f4fbff', '#eff6ff', '#dbeafe', '#bfdbfe', '#93c5fd', '#60a5fa', '#3b82f6', '#2563eb', '#1d4ed8', '#1e40af', '#1e3a8a', '#172554'],
        'indigo' => ['#f0efff', '#e0e7ff', '#c7d2fe', '#a5b4fc', '#818cf8', '#6366f1', '#4f46e5', '#4338ca', '#3730a3', '#312e81', '#272c61', '#1e1b4b'],
        'violet' => ['#faf5ff', '#f5f3ff', '#ede9fe', '#ddd6fe', '#c4b4fd', '#a78bfa', '#8b5cf6', '#7c3eed', '#6d28d9', '#5b21b6', '#4c1d95', '#3f185f'],
        'purple' => ['#faf5ff', '#f3e8ff', '#e9d5ff', '#d8b4fe', '#c084fc', '#a855f7', '#9333ea', '#7e22ce', '#6b21a8', '#581c87', '#481867', '#3b1454'],
        'fuchsia' => ['#faf4ff', '#fae8ff', '#f5d0fe', '#f0abfc', '#e879f9', '#d946ef', '#c026d3', '#a21caf', '#86198f', '#701a75', '#631963', '#4a134a'],
        'pink' => ['#fff2f8', '#fee7f3', '#fccfe8', '#f9a8d4', '#f472b6', '#ec4899', '#db2777', '#be185d', '#9d184d', '#831843', '#6b1a3d', '#501631'],
        'rose' => ['#fff1f2', '#fee4e6', '#fccdd3', '#f9a4af', '#f67b8d', '#f1526b', '#e92949', '#d4173b', '#b41234', '#93112f', '#77162d', '#5a1125'],
        'sandal' => ['#fcfbf9', '#faf9f5', '#f5f3ec', '#ebe7da', '#dcd5c1', '#cabfa3', '#b5a683', '#9d8b66', '#83714f', '#68583d', '#50422e', '#3b3021'],
        'desert-sand' => ['#fefcf8', '#fcf8f0', '#f8eee0', '#f1dfc7', '#e7cba7', '#d9b388', '#c6976a', '#ae7c52', '#93623f', '#794d30', '#643f27', '#54321f'],
        'salmon' => ['#fff9f8', '#fef3f2', '#fde8e5', '#fad7d2', '#f5beb6', '#ec9d92', '#e07b6d', '#ce5c4c', '#b34534', '#933729', '#792b20', '#5f2017'],
        'autumn-rust' => ['#fef7f2', '#fdf0e9', '#fbe0d1', '#f7c7ad', '#f1a67f', '#e88052', '#d95b2e', '#ba441c', '#9a3416', '#7f2b15', '#6a2514', '#571e11'],
        'slate' => ['#fcfcfd', '#f9fafb', '#f3f4f6', '#e5e7eb', '#d1d5db', '#9ca3af', '#6b7280', '#4b5563', '#334155', '#1e293b', '#0f172a', '#020617'],
        'dark-slate' => ['#fbfbfc', '#f5f6f7', '#eff0f2', '#e2e4e8', '#c9cdd3', '#949ba7', '#5d6472', '#3d4755', '#283548', '#141e2f', '#0a1122', '#010413'],
        'blackout' => ['#fcfcfd', '#f9fafb', '#f3f4f6', '#e5e7eb', '#d1d5db', '#9ca3af', '#4b5563', '#374151', '#111827', '#000000', '#000000', '#000000'],
        'obsidian' => ['#f6f5f7', '#ecebee', '#dddcdf', '#c9c8cc', '#abaaaf', '#838288', '#5b5a61', '#3d3c43', '#29282f', '#1a1920', '#100f16', '#0b0a11'],
        'amethyst' => ['#fcfbfd', '#f9f8fb', '#f3f1f6', '#e5e2eb', '#d1cbdb', '#9c94af', '#6b6480', '#4b4763', '#333355', '#1e1e3b', '#0f0f2a', '#020217'],
        'opal' => ['#fcfdfe', '#f8fafc', '#f1f5f9', '#e2e8f0', '#cbd5e1', '#94a3b8', '#64748b', '#475569', '#334155', '#1e293b', '#0f172a', '#080f20'],
        'gray' => ['#fafafa', '#f9fafb', '#f3f4f6', '#e5e7eb', '#d1d5db', '#9ca3af', '#6b7280', '#4b5563', '#374151', '#1f2937', '#111827', '#080f1d'],
        'zinc' => ['#f9fafb', '#fafafa', '#f4f4f5', '#e4e4e7', '#d4d4d8', '#a1a1aa', '#71717a', '#52525b', '#3f3f46', '#27272a', '#18181b', '#0e0e11'],
        'neutral' => ['#fdfdfd', '#fafafa', '#f5f5f5', '#e5e5e5', '#d4d4d4', '#a3a3a3', '#737373', '#525252', '#404040', '#262626', '#171717', '#0d0d0d'],
        'stone' => ['#fdfdfc', '#fafaf9', '#f5f5f4', '#e7e5e4', '#d6d3d1', '#a8a29e', '#78716c', '#57534e', '#44403c', '#292524', '#1c1917', '#0c0a09'],
        'sandstone' => ['#fcfbfa', '#f9f7f5', '#f3efeb', '#e5ddd7', '#d1c5bc', '#9c8c80', '#6b5b4f', '#4b3e34', '#332820', '#1e1610', '#0f0a06', '#020100'],
        'rose-quartz' => ['#fcfafa', '#f9f5f5', '#f3eced', '#e5dbdd', '#d1c4c7', '#9c8c90', '#6b5f63', '#4b4246', '#332d31', '#1e1b1e', '#0f0d0f', '#020102'],
        'olive' => ['#fbfcf9', '#f7f9f3', '#eff2e9', '#e2e7d9', '#d0d7c3', '#b1baa0', '#8f997c', '#5e6752', '#414b37', '#303828', '#1e2014', '#0e100a'],
        'smaragd' => ['#fcfffd', '#f2f7f3', '#dfece1', '#c2d6c6', '#9eb7a6', '#869c8d', '#56715f', '#42574a', '#323f37', '#28302d', '#1e201f', '#131414'],
    ];

    public const SHADES = [25, 50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];

    /**
     * The shades a primary sidebar takes from its palette: background, hover, dropdown, text, icon, icon-hover.
     * Palettes that are not listed use the default.
     */
    private const SIDEBAR = [
        'aura-indigo' => [700, 600, 800, 200, 300, 50],
        'aura' => [700, 600, 800, 300, 200, 100],
        'orange' => [500, 600, 600, 200, 200, 100],
        'amber' => [500, 600, 600, 200, 200, 100],
        'yellow' => [500, 600, 600, 200, 200, 100],
        'lime' => [600, 700, 700, 300, 200, 100],
        'green' => [600, 700, 700, 300, 200, 100],
        'emerald' => [600, 700, 700, 300, 200, 100],
        'mountain-meadow' => [600, 500, 700, 200, 100, 50],
        'teal' => [600, 700, 700, 300, 200, 100],
        'ocean-breeze' => [700, 600, 800, 200, 100, 50],
        'cyan' => [600, 500, 700, 200, 200, 100],
        'sky' => [600, 500, 700, 200, 200, 100],
        'violet' => [600, 500, 700, 200, 200, 100],
        'purple' => [600, 500, 700, 200, 200, 100],
        'fuchsia' => [600, 500, 700, 200, 200, 100],
        'pink' => [600, 500, 700, 200, 200, 100],
        'rose' => [600, 500, 700, 200, 200, 100],
    ];

    private const SIDEBAR_DEFAULT = [600, 500, 700, 300, 200, 100];

    public static function label(string $palette): string
    {
        return ucwords(str_replace('-', ' ', $palette));
    }

    /** @return array<string, int> sidebar color name => primary shade */
    public static function sidebarShades(string $palette): array
    {
        return array_combine(
            ['background', 'hover', 'dropdown', 'text', 'icon', 'icon-hover'],
            self::SIDEBAR[$palette] ?? self::SIDEBAR_DEFAULT,
        );
    }
}
