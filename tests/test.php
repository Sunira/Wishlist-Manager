<?php
// CLI-only. The test runner copies these fixtures into a disposable directory.
if ('cli' !== PHP_SAPI || !getenv('PWM_TEST_DIR') || !getenv('WP_LOCAL_ROOT')) {
	exit(1);
}
define('WP_DISABLE_FATAL_ERROR_HANDLER',true);
define('ABSPATH',getenv('WP_LOCAL_ROOT').'/');
define('WP_CONTENT_DIR',__DIR__.'/content');
define('WP_PLUGIN_DIR',dirname(getcwd()));
define('WP_CONTENT_URL','http://pwm.test/wp-content');
define('WP_DEBUG',true);define('WP_DEBUG_DISPLAY',true);define('DISABLE_WP_CRON',true);
define('WP_ADMIN',true);define('DOING_AJAX',true);
$_SERVER['HTTP_HOST']='pwm.test';$_SERVER['REQUEST_URI']='/wp-admin/admin-ajax.php';$_SERVER['SERVER_PROTOCOL']='HTTP/1.1';$_SERVER['REQUEST_METHOD']='POST';
$table_prefix='wp_';
require ABSPATH.'wp-settings.php';
function verify($ok,$msg){if(!$ok)throw new Exception("FAILED $msg");fwrite(STDERR,"PASS $msg\n");}
verify(class_exists('PWM_Database'),"WordPress $wp_version loaded plugin ".PWM_VERSION);
require_once ABSPATH.'wp-admin/includes/admin.php';
$wpdb->pdo->exec("INSERT INTO wp_users VALUES(7,'tester','','test@example.test','tester','tester',0)");
update_user_meta(7,'wp_capabilities',['administrator'=>true]);wp_set_current_user(7);
verify(current_user_can('manage_wishlist_items'),'Admin role');
$db=PWM_Database::get_instance();
foreach([['Books',7,12],['Books',7,5],['Art',7,3],['Books',8,8]] as $i=>[$cat,$uid,$price]){
 $sample=['title'=>"O'Reilly pen $i",'category'=>$cat,'price'=>$price,'image_url'=>'https://example.test/img.jpg','product_url'=>'https://example.test/product','user_id'=>$uid,'reason'=>'nice, "pen"'];
 if(!$db->insert_item($sample))throw new Exception('insert failed');
}
$wpdb->pdo->exec("UPDATE wp_wishlist_items SET created_at='2026-01-01 12:00:00'");
verify(count($db->get_items())===4,'Four test records');
function renderList($attrs=''){return do_shortcode('[personal_wishlist '.$attrs.']');}
$html=renderList('category="Books" limit="1" user_id="7" sort="price_asc"');
verify(substr_count($html,'data-item-id=')===1 && strpos($html,'data-item-id="2"')!==false,'Initial scoped wishlist');
verify(substr_count($html, 'href="https://example.test/product"') === 1 &&
 preg_match('~<a href="https://example\.test/product"[^>]*>\s*<img [^>]*class="wishlist-card-photo"[^>]*>\s*</a>~', $html),
 'Card links to the product once through its image');
verify(strpos($html,'Showing 1 item')!==false,'Count matches limited list');
set_current_screen('toplevel_page_wishlist');
update_option('pwm_items_per_page',2);
$_SERVER['REQUEST_URI']='/wp-admin/admin.php?page=wishlist';
ob_start();require 'admin/views/items-list.php';$list=ob_get_clean();
verify(count($list_table->items)===2 && (int)$list_table->get_pagination_arg('total_pages')===2,'Admin page size and number of pages');
verify(preg_match('/<form method="post"[^>]*>.*?name="_wpnonce" value="([^"]+)"/s',$list,$matches) && wp_verify_nonce($matches[1],'bulk-items'),'Bulk form and nonce');
function catchRedirect($url){throw new RuntimeException($url);}
add_filter('wp_redirect','catchRedirect');
foreach(['action','action2'] as $key){
 $wpdb->pdo->beginTransaction();
 $_REQUEST=$_POST=['page'=>'wishlist',$key=>'bulk-delete','items'=>['1','3'],'_wpnonce'=>$matches[1]];
 try{PWM_Admin::get_instance()->handle_actions();}catch(RuntimeException $e){verify(strpos($e->getMessage(),'bulk_deleted')!==false,'Delete redirect');}
 verify(count($db->get_items())===2 && $db->get_item(2) && $db->get_item(4),"Bulk delete $key only selected rows");
 $wpdb->pdo->rollBack();
}
$_REQUEST=$_POST=[];
function settingsHtml($tab){
 $_GET=['tab'=>$tab];ob_start();require 'admin/views/settings.php';return ob_get_clean();
}
$settings=settingsHtml('import-export');
foreach(['csv','json'] as $type){
 verify(preg_match('/href="([^"]*action=pwm_export_'.$type.'[^"]*)"/',$settings,$link),'Export link '.$type);
 parse_str(parse_url(html_entity_decode($link[1]),PHP_URL_QUERY),$_GET);
 verify(has_action('wp_ajax_'.$_GET['action']) && wp_verify_nonce($_GET['nonce'],'pwm_export'),'WordPress export hook '.$type);
 if(($argv[1]??'')===$type)do_action('wp_ajax_'.$_GET['action']);
}
$_GET=[];
if(($argv[1]??'')==='bookmark'){
 echo substr(pwm_get_quick_add_bookmarklet(),11);exit;
}

verify(strpos($html,'value="price_asc"  selected')!==false,'Sort selection follows shortcode');
verify(strpos(renderList('sort="price_desc" show_sort="false"'),'data-sort="price_desc"')!==false,'Hidden sort uses configured order');
add_filter('wp_die_ajax_handler',function(){return function(){throw new RuntimeException('ajax-end');};});
function filterResult($markup,$params){
 preg_match('/data-scope="([^"]+)" data-signature="([^"]+)"/',$markup,$m);
 $_REQUEST=$_POST=wp_slash($params+['nonce'=>wp_create_nonce('pwm_frontend_nonce'),'scope'=>html_entity_decode($m[1]),'signature'=>$m[2],'sort'=>'price_asc']);
 ob_start();try{do_action('wp_ajax_pwm_filter_items');}catch(RuntimeException $ex){if($ex->getMessage()!=='ajax-end')throw $ex;}
 $_POST=$_REQUEST=[];return json_decode(ob_get_clean(),true);
}
$result=filterResult($html,['search'=>"O'Reilly",'category'=>'Art']);
verify($result['data']['count']===1 && strpos($result['data']['html'],'data-item-id="2"')!==false,'Search retains category, owner and limit');
$block=PWM_Blocks::get_instance()->render_wishlist_block(['categories'=>['Books'],'userId'=>7]);
verify(filterResult($block,['category'=>'Art'])['data']['count']===0,'Block categories restrict filtering');
verify(filterResult($block,[])['data']['count']===2,'Reset restores block scope');
verify(filterResult($block,['scope'=>'[]'])['success']===false,'Reject altered scope');
$both=$html.$block;
preg_match_all('/ id="([^"]+)"/',$both,$matches);
verify(count($matches[1])>15 && count(array_unique($matches[1]))===count($matches[1]),'No duplicate IDs in two wishlists');
preg_match_all('/ (?:for|aria-controls)="([^"]+)"/',$both,$refs);
verify(!array_diff($refs[1],$matches[1]),'All labels and mobile controls resolve');
file_put_contents(__DIR__.'/both',$both);
$_POST=$_REQUEST=wp_slash(['add_category'=>1,'pwm_category_nonce'=>wp_create_nonce('pwm_add_category'),'category_name'=>"Cat's Toys"]);
PWM_Admin::get_instance()->handle_actions();
PWM_Admin::get_instance()->handle_actions();
$_REQUEST=$_POST=[];
verify(get_option('pwm_saved_categories')===["Cat's Toys"] && count(pwm_get_categories())===3,'Save empty category once');
$sample['category']="Cat's Toys";$id=$db->insert_item($sample);
verify(count(pwm_get_categories())===3 && (int)pwm_get_categories()[2]->count===1,'First item merges with saved category');
$_GET=['category'=>'Art'];$list_table->prepare_items();
verify(count($list_table->items)===1 && (int)$list_table->get_pagination_arg('total_items')===1,'Category View Items and count');
$_GET=[];$db->delete_item($id);
require_once 'includes/class-import.php';
verify(substr_count($settings,'<form ')===1 && strpos($settings,'multipart/form-data')!==false,'Single import form');
foreach(['csv','json'] as $fmt){
 $start=count($db->get_items());
 verify(PWM_Import::import_file(__DIR__.'/items.'.$fmt,$fmt)===4 && count($db->get_items())===$start+4,"$fmt append export");
 verify(count($db->get_items(['user_id'=>8]))===1,'Import ignores owner IDs');
}
file_put_contents(__DIR__.'/bad.json',json_encode([$sample,['title'=>'broken']]));
verify(is_wp_error(PWM_Import::import_file(__DIR__.'/bad.json','json')) && count($db->get_items())===12,'Invalid row rejects file without partial inserts');
$multi=renderList('categories="Art, Games"');
verify(substr_count($multi,'data-item-id=')===3 && filterResult($multi,['category'=>'Books'])['data']['count']===0,'Comma-separated categories apply on render and AJAX');
$_POST=wp_slash($sample+['pwm_save_item'=>'','pwm_nonce'=>wp_create_nonce('pwm_save_item')]);
try{PWM_Admin::get_instance()->handle_actions();}catch(RuntimeException $ex){verify(strpos($ex->getMessage(),'message=added')!==false,'Saved item redirect');}
$_POST=[];
$added=$db->get_items(['category'=>"Cat's Toys",'user_id'=>7]);
verify(count($added)===1 && $added[0]->title===$sample['title'],'Category and title preserve apostrophes');
verify(get_plugin_data(getcwd().'/personal-wishlist-manager.php',false,false)['Version']===PWM_VERSION,'Plugin header and asset versions agree');
wp_set_current_user(0);
$guest=renderList('category="Art" limit="1"');
verify(filterResult($guest,[])['data']['count']===1,'Guest filter retains limit');
function category_screen($args=[]){
 $_GET=wp_slash($args+['page'=>'wishlist-categories']);
 ob_start();require 'admin/views/categories.php';return ob_get_clean();
}
function rename_request($old,$new){
 $screen=category_screen(['pwm_edit_category'=>$old]);
 verify(preg_match('/name="pwm_category_nonce" value="([^"]+)"/',$screen,$m) && wp_verify_nonce($m[1],'pwm_rename_category_'.$old),'Rename form scoped to '.$old);
 $_REQUEST=$_POST=wp_slash(['pwm_rename_category'=>1,'pwm_original_category'=>$old,'category_name'=>$new,'pwm_category_nonce'=>$m[1]]);
 try{PWM_Admin::get_instance()->handle_actions();}catch(RuntimeException $e){
 parse_str(parse_url($e->getMessage(),PHP_URL_QUERY),$args);
 return $args['pwm_renamed']??null;
 }finally{$_REQUEST=$_POST=[];}
}
$_GET=['page'=>'wishlist-categories'];
$_REQUEST=$_POST=['pwm_rename_category'=>1,'pwm_original_category'=>'Books','category_name'=>'Invalid'];
PWM_Admin::get_instance()->handle_actions();
verify($db->get_item(1)->category==='Books','Guest cannot rename');
$_REQUEST=$_POST=[];
wp_set_current_user(7);
$screen=category_screen();
verify(strpos($screen,'pwm_edit_category=Books')!==false && strpos($screen,'Add New Category')!==false,'Rename links and add form coexist');
$before=$db->get_items(['category'=>'Books','orderby'=>'price']);
$other=$db->get_items(['category'=>'Art']);
verify(count($before)>2 && count(array_unique(wp_list_pluck($before,'user_id')))===2,'Multiple owners');
verify(strpos(category_screen(['pwm_edit_category'=>'Books']),'update '.count($before).' wishlist items')!==false,'Affected count preview');
verify(rename_request('Books','ART')===null && $db->get_item(1)->category==='Books','No implicit merge');
verify((string)count($before)===rename_request('Books',"Arts & Crafts + Kid's"),'Rename all matching items');
verify(!$db->get_items(['category'=>'Books']) && $db->get_items(['category'=>'Art'])==$other,'No old rows or unrelated changes');
foreach($before as $row){$row->category="Arts & Crafts + Kid's";}
verify($before==$db->get_items(['category'=>"Arts & Crafts + Kid's",'orderby'=>'price']),'IDs, owners and other fields preserved');
verify(strpos(category_screen(),'pwm_edit_category=Arts%20%26%20Crafts%20%2B%20Kid%27s')!==false,'Special characters in rename URL');
verify(rename_request("Arts & Crafts + Kid's",'Reading')!==null,'Special characters in original name');
verify(is_wp_error($db->rename_category('Books','New')),'Stale source rejected');
foreach(['','__new__','Reading',str_repeat('a',101)] as $bad)verify(is_wp_error($db->rename_category('Reading',$bad)),'Invalid target rejected');
verify(rename_request('Reading','reading')!==null,'Capitalization change');
update_option('pwm_saved_categories',["Cat's Toys",'Empty']);
verify(rename_request('Empty','Unused')==='0' && in_array('Unused',wp_list_pluck(pwm_get_categories(),'category'),true),'Rename empty saved category');
$prevent=function($value,$old){return $old;};
add_filter('pre_update_option_pwm_saved_categories',$prevent,10,2);
verify(is_wp_error($db->rename_category("Cat's Toys",'Rollback')) && count($db->get_items(['category'=>"Cat's Toys"]))===1,'Option failure rolls back item updates');
remove_filter('pre_update_option_pwm_saved_categories',$prevent);
verify(rename_request("Cat's Toys",'Pets')==='1' && get_option('pwm_saved_categories')===['Pets','Unused'] && !in_array("Cat's Toys",wp_list_pluck(pwm_get_categories(),'category'),true),'Saved and item categories remain synchronized');
function quick_request($fields){
 $_REQUEST=$_POST=wp_slash($fields);$_GET=[];
 ob_start();
 try{PWM_Ajax::get_instance()->handle_quick_add();}catch(RuntimeException $ex){echo $ex->getMessage();}
 $_REQUEST=$_POST=[];return ob_get_clean();
}
function mode_save($mode,$rotate=false){
 $_REQUEST=$_POST=['pwm_save_settings'=>1,'_wpnonce'=>wp_create_nonce('pwm_settings_nonce'),'pwm_custom_css'=>'','pwm_quick_mode'=>$mode];
 if($rotate)$_POST['pwm_rotate_token']=1;
 settingsHtml('advanced');$_REQUEST=$_POST=$_GET=[];
}
$token=pwm_get_quick_add_token();
wp_set_current_user(0);
verify(quick_request(['token'=>$token])==='ajax-end','Quick Add blocks signed-out access by default');
wp_set_current_user(7);
mode_save('guest');
verify((int)get_option('pwm_quick_owner')===7 && pwm_get_quick_add_token()!==$token,'Guest access has explicit owner and new token');
$previous=pwm_get_quick_add_token();mode_save('guest',true);
verify($previous!==pwm_get_quick_add_token(),'Revoke old bookmarklet');
mode_save('disabled');
verify(quick_request(['token'=>pwm_get_quick_add_token()])==='ajax-end','Disabled Quick Add');
mode_save('login');
verify(in_array('Pets',pwm_get_wishlist_category_names(),true),'Quick Add uses renamed wishlist categories');
function quick_fields(){
 return ['token'=>pwm_get_quick_add_token(),'pwm_quick_add_submit'=>1,'pwm_quick_add_nonce'=>wp_create_nonce('pwm_quick_add_submit'),'title'=>'Quick sample','product_url'=>'https://example.test/item','price'=>'12.95','category'=>'Pets'];
}
mode_save('guest');wp_set_current_user(0);
quick_request(quick_fields());
$item=$db->get_items(['search'=>'Quick sample'])[0]??null;
verify($item && (int)$item->user_id===7 && strpos($item->image_url,'placeholder.svg')!==false,'Guest placeholder without download and explicit owner');
wp_set_current_user(7);mode_save('login');
$media=new ReflectionMethod(PWM_Ajax::class,'sideload_quick_add_image');
$media->setAccessible(true);
$download=function()use($media){return $media->invoke(PWM_Ajax::get_instance(),'https://example.test/product','Sample',7);};
verify($download()->get_error_code()==='upload_permission','Media requires upload capability');
wp_get_current_user()->add_cap('upload_files');
$mock=function($pre,$args)use(&$tmp,&$large){
 $tmp=$args['filename'];
 file_put_contents($tmp,$large?str_repeat('A',$args['limit_response_size']):'invalid media');
 return ['response'=>['code'=>200]];
};
add_filter('pre_http_request',$mock,10,2);
$large=false;verify($download()->get_error_code()==='image' && !file_exists($tmp),'Invalid image rejected and removed');
$large=true;verify($download()->get_error_code()==='size' && !file_exists($tmp),'Oversized download rejected and removed');
remove_filter('pre_http_request',$mock);
foreach(['-1','9.999','999999999','1e2','12oops'] as $bad){
 verify((bool)pwm_validate_item_data(['price'=>$bad]+$sample),'Invalid price '.$bad);
}
verify(!pwm_is_web_url('ftp://example.test/file') && pwm_is_web_url('https://example.test/?a=%26'),'HTTP product URLs only');
verify(count(pwm_validate_item_data(['category'=>str_repeat('x',101),'title'=>str_repeat('a',256)]+$sample))===2,'Enforce database text limits');
$type=WP_Block_Type_Registry::get_instance()->get_registered('personal-wishlist-manager/wishlist');
verify($type && $type->api_version===3 && $type->is_dynamic(),'API v3 dynamic block registered from metadata');
verify(in_array('pwm-wishlist-block',$type->editor_script_handles,true) && wp_script_is('pwm-wishlist-block','registered'),'Editor script registered');
verify(in_array('pwm-wishlist-block-editor',$type->editor_style_handles,true) && in_array('pwm-frontend-styles',wp_styles()->registered['pwm-wishlist-block-editor']->deps,true),'Block content styles registered');
$render=do_blocks('<!-- wp:personal-wishlist-manager/wishlist {"columns":2,"limit":1,"categories":["Art"]} /-->');
verify(strpos($render,'data-columns="2"')!==false && substr_count($render,'data-item-id=')===1,'Previously saved dynamic block renders');
PWM_Blocks::get_instance()->enqueue_block_editor_assets();
file_put_contents(__DIR__.'/block-data',wp_scripts()->get_data('pwm-wishlist-block','data'));
verify((int)get_option('pwm_schema_version')===PWM_Database::SCHEMA_VERSION,'Existing schema versioned');
$wpdb->pdo->exec("ALTER TABLE wp_wishlist_items ADD COLUMN tags TEXT DEFAULT 'legacy'");
delete_option('pwm_schema_version');
$db->maybe_migrate_schema();
verify(!isset($db->get_item(1)->tags) && !isset($db->get_items()[0]->tags) && $wpdb->get_var('SELECT tags FROM wp_wishlist_items WHERE id=1')==='legacy','Legacy data preserved and excluded from exports');
$wpdb->last_query='idle';$db->maybe_migrate_schema();
verify($wpdb->last_query==='idle','No repeat schema queries');
$frontend=PWM_Frontend::get_instance();
update_option('pwm_custom_css','.wishlist-card{color:blue}');
$frontend->enqueue_frontend_assets();
verify(!wp_script_is('pwm-frontend-scripts','enqueued') && !wp_style_is('pwm-frontend-styles','enqueued'),'Unrelated page skips wishlist assets');
$frontend->enqueue_list_assets();$frontend->enqueue_list_assets();
verify(wp_script_is('pwm-frontend-scripts','enqueued') && wp_style_is('pwm-frontend-styles','enqueued'),'Wishlist loads scripts and styles');
verify(count(wp_styles()->get_data('pwm-frontend-styles','after'))===1,'Custom CSS attached once');
$criteria=['search'=>'pen','categories'=>['reading','Art'],'user_id'=>7,'max_price'=>12];
verify($db->get_items_count($criteria)===count($db->get_items($criteria)),'Count and item filters agree');
$ties=$db->get_items(['limit'=>2,'orderby'=>'created_at','order'=>'ASC']);
verify($ties[0]->id===1 && $ties[1]->id===2,'Stable tie order for pagination');
$paged=renderList('per_page="2" limit="5" sort="price_asc" show_filters="false"');
verify(substr_count($paged,'data-item-id=')===2 && strpos($paged,'Page 1 of 3 (5 items)')!==false,'First page respects total limit without filter controls');
$ids=[];
foreach([1,2,3] as $number){
 $page=filterResult($paged,['page_number'=>$number])['data'];
 preg_match_all('/data-item-id="(\d+)"/',$page['html'],$matched);
 $ids=array_merge($ids,$matched[1]);
}
verify(count(array_unique($ids))===5 && $page['count']===1,'No duplicate cards and partial last page');
verify(filterResult($paged,['page_number'=>999])['data']['page']===3,'Clamp invalid page');
verify(filterResult($paged,['search'=>'absent','page_number'=>3])['data']['navigation']==='','No controls for zero results');
verify(filterResult($html,['page_number'=>3])['data']['page']===1,'Older unpaginated lists ignore page changes');
verify(filterResult(renderList('category="reading" user_id="7" per_page="1"'),['page_number'=>2])['data']['pages']===$db->get_items_count(['category'=>'reading','user_id'=>7]),'Paging retains user and category');
$blockPage=do_blocks('<!-- wp:personal-wishlist-manager/wishlist {"perPage":2,"limit":3} /-->');
verify(strpos($blockPage,'Page 1 of 2 (3 items)')!==false && filterResult($blockPage,['page_number'=>2])['data']['count']===1,'Paginated block and capped final page');
verify(strpos(settingsHtml('shortcode'),'id="pwm-gen-page-size"')!==false,'Shortcode builder offers pagination');
$importForm=settingsHtml('import-export');
verify(preg_match('/name="pwm_import_nonce" value="([^"]+)"/',$importForm,$nonce) && substr_count($importForm,'name="_wp_http_referer"')===1,'Import form sends exactly one matching nonce and referer');
$_GET=['page'=>'wishlist-settings','tab'=>'import-export'];
$_REQUEST=$_POST=['pwm_import'=>1,'pwm_import_nonce'=>$nonce[1]];
$_FILES=['pwm_import_file'=>['error'=>UPLOAD_ERR_NO_FILE]];
PWM_Admin::get_instance()->handle_actions();
$messages=get_settings_errors('pwm_messages');
verify(strpos(end($messages)['message'],'Choose a CSV or JSON')!==false,'Rendered import nonce reaches upload validation');
$_GET=$_REQUEST=$_POST=$_FILES=[];
verify((int)get_option('pwm_quick_last_used')>0,'Successful Quick Add records last use');
$_REQUEST=$_POST=['pwm_save_settings'=>1,'_wpnonce'=>wp_create_nonce('pwm_settings_nonce'),'pwm_image_limit_mb'=>2,'pwm_quick_mode'=>'login'];
verify(strpos(settingsHtml('advanced'),'Settings saved successfully')!==false && (int)get_option('pwm_image_limit_mb')===2,'Advanced image size preference and confirmation');
$_REQUEST=$_POST=['pwm_save_settings'=>1,'_wpnonce'=>wp_create_nonce('pwm_settings_nonce'),'pwm_default_columns'=>99,'pwm_currency_position'=>'invalid','pwm_default_sort'=>'invalid'];
settingsHtml('display');
verify((int)get_option('pwm_default_columns')===4 && get_option('pwm_default_sort')==='date_desc' && get_option('pwm_currency_position')==='before','Settings constraints enforced');
$_REQUEST=$_POST=$_GET=[];
