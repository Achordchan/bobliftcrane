<?php
// Checks the "remove" planning of the boblift_specs field without WordPress: php scripts/test-product-specs-remove.php
define('ABSPATH', __DIR__);
class WP_Error
{
    public function __construct(public string $code = '', public string $message = '', public array $data = [])
    {
    }
}
function is_wp_error($thing): bool
{
    return $thing instanceof WP_Error;
}
function add_action(...$args): void
{
}
function add_filter(...$args): void
{
}
function sanitize_text_field(string $value): string
{
    return trim(preg_replace('/\s+/', ' ', strip_tags($value)));
}
require __DIR__ . '/../inc/rest-product-specs.php';
// The alignment check of inc/product-guide.php, copied without the rest of that file.
function boblift_spec_rows_aligned(array $local, array $english): bool
{
    return $local !== [] && count($local) === count($english);
}

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n";
    $failures += $ok ? 0 : 1;
}

$tables = [
    'en' => [['label' => 'Rated Working Pressure', 'value' => '20 MPa'], ['label' => 'Rated Flow', 'value' => '80 L/min'], ['label' => 'Machine Self Weight', 'value' => '1,400 kg']],
    'ar' => [['label' => 'ضغط العمل', 'value' => '20 MPa'], ['label' => 'التدفق', 'value' => '80 L/min'], ['label' => 'الوزن', 'value' => '1,400 kg']],
    'zh' => [['label' => '额定工作压力', 'value' => '20 MPa'], ['label' => '额定流量', 'value' => '80 L/min'], ['label' => '自重', 'value' => '1,400 kg']],
];

$rows = boblift_product_specs_plan_rows($tables, ['remove' => [['label' => 'Rated Flow']]]);
check('removes the row in every language', !is_wp_error($rows) && array_keys($rows) === ['en', 'ar', 'zh']
    && $rows['en'] === [$tables['en'][0], $tables['en'][2]] && $rows['ar'] === [$tables['ar'][0], $tables['ar'][2]] && $rows['zh'] === [$tables['zh'][0], $tables['zh'][2]]);

$done = $rows;
$rows = boblift_product_specs_plan_rows($done, ['remove' => [['label' => 'Rated Flow']]]);
check('sending it again changes nothing', $rows === []);

$rows = boblift_product_specs_plan_rows($tables, ['remove' => [['label' => '']]]);
check('refuses an empty label', is_wp_error($rows) && $rows->code === 'boblift_specs_remove');

$twice = $tables;
foreach ($twice as $language => $table) {
    $twice[$language][] = $table[1];
}
$rows = boblift_product_specs_plan_rows($twice, ['remove' => [['label' => 'Rated Flow']]]);
check('refuses a label two rows have', is_wp_error($rows) && $rows->code === 'boblift_specs_label');

$one = ['en' => [['label' => 'Rated Flow', 'value' => '80 L/min']], 'zh' => [['label' => '额定流量', 'value' => '80 L/min']]];
$rows = boblift_product_specs_plan_rows($one, ['remove' => [['label' => 'Rated Flow']]]);
check('refuses to empty the table', is_wp_error($rows) && $rows->code === 'boblift_specs_remove');

$rows = boblift_product_specs_plan_rows($tables, ['set' => [['label' => 'Machine Self Weight', 'value' => '1,500 kg']], 'remove' => [['label' => 'Rated Flow']]]);
check('works with "set" in the same request', !is_wp_error($rows) && count($rows['en']) === 2 && $rows['en'][1] === ['label' => 'Machine Self Weight', 'value' => '1,500 kg'] && $rows['zh'][1]['value'] === '1,500 kg');

$misaligned = $tables;
array_pop($misaligned['ar']);
$rows = boblift_product_specs_plan_rows($misaligned, ['remove' => [['label' => 'Rated Flow']]]);
check('refuses when a translation does not follow the English rows', is_wp_error($rows) && $rows->code === 'boblift_specs_aligned');

exit($failures === 0 ? 0 : 1);
