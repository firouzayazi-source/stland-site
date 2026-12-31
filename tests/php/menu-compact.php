<?php
// گروه‌های دسته زیرِ «دسته‌بندی کالاها»، «خانه» حذف، «درباره ما» زیرِ «تماس با ما»
define( 'ABSPATH', __DIR__ );
function add_action() {}
require __DIR__ . '/../../wp-content/plugins/stland-home/includes/menu-compact.php';
$i = static fn( $id, $parent, $title, $url, $object = 'custom' ) => (object) [ 'ID' => $id, 'db_id' => $id, 'object_id' => (string) $id, 'menu_item_parent' => (string) $parent, 'title' => $title, 'url' => $url, 'object' => $object ];
$h = 'https://x.ir';
$out = stlh_menu_compact_apply( [
	$i( 1, 0, 'خانه', "$h/" ), $i( 2, 0, 'آیفون', '#' ), $i( 3, 2, 'نو', "$h/a/", 'product_cat' ), $i( 4, 0, 'دیجیتال', "$h/d/", 'product_cat' ),
	$i( 5, 0, 'لیست', "$h/list/" ), $i( 6, 0, 'درباره', "$h/about/" ), $i( 7, 0, 'تماس', "$h/contact/" ),
], "$h/", "$h/contact/", "$h/about/", 'دسته‌بندی' );
$got = implode( ' ', array_map( static fn( $x ) => $x->ID . ':' . $x->menu_item_parent, $out ) );
$want = '950000000:0 2:950000000 3:2 4:950000000 5:0 7:0 6:7';
if ( $got !== $want ) { echo "FAIL menu-compact: $got\n"; exit( 1 ); }
echo "OK menu-compact\n";
