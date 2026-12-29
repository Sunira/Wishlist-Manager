<?php
// CLI-only. The test runner copies these fixtures into a disposable directory.
if ('cli' !== PHP_SAPI || !getenv('PWM_TEST_DIR') || !getenv('WP_LOCAL_ROOT')) {
	exit(1);
}
class LocalTestDb extends wpdb {
 public $pdo;
 function __construct(){
  $this->pdo=new PDO('sqlite::memory:');
  $this->ready=true;
  $this->charset='utf8mb4';
  $this->pdo->exec("CREATE TABLE wp_options(option_id INTEGER PRIMARY KEY,option_name TEXT UNIQUE,option_value TEXT,autoload TEXT DEFAULT 'yes');
  CREATE TABLE wp_wishlist_items(id INTEGER PRIMARY KEY,title TEXT,category TEXT,image_url TEXT,product_url TEXT,price REAL,reason TEXT,user_id INTEGER,created_at TEXT DEFAULT CURRENT_TIMESTAMP,updated_at TEXT DEFAULT CURRENT_TIMESTAMP);
  CREATE TABLE wp_users(ID INTEGER PRIMARY KEY,user_login TEXT,user_pass TEXT,user_email TEXT,user_nicename TEXT,display_name TEXT,user_status INTEGER);
  CREATE TABLE wp_usermeta(umeta_id INTEGER PRIMARY KEY,user_id INTEGER,meta_key TEXT,meta_value TEXT);");
  foreach(['siteurl'=>'http://pwm.test','home'=>'http://pwm.test','blogname'=>'Wishlist test','blog_charset'=>'UTF-8','template'=>'test','stylesheet'=>'test','active_plugins'=>serialize(['personal-wishlist-manager/personal-wishlist-manager.php']),'wp_user_roles'=>serialize(['administrator'=>['name'=>'Administrator','capabilities'=>['read'=>true,'manage_options'=>true,'manage_wishlist_items'=>true]]])] as $key=>$value)
   $this->pdo->prepare('INSERT INTO wp_options(option_name,option_value) VALUES(?,?)')->execute([$key,$value]);
 }
 function db_server_info(){return '8.0.35';}
 function _real_escape($data){return $this->add_placeholder_escape(str_replace("'","''",(string)$data));}
 function get_col_charset($table,$column){return false;}
 function get_col_length($table,$column){return false;}
 function query($sql){
  $this->flush();$sql=$this->remove_placeholder_escape($sql);
  if(preg_match('/^SHOW (TABLES|COLUMNS)/i',$sql))return 0;
  $sql=preg_replace('/ ON DUPLICATE KEY UPDATE .*/is',' ON CONFLICT(option_name) DO UPDATE SET option_value=excluded.option_value,autoload=excluded.autoload',$sql);
  if($sql==='START TRANSACTION')$sql='BEGIN TRANSACTION';
  $this->last_query=$sql;
  try{
   if(preg_match('/^\s*SELECT/i',$sql)){
    $this->last_result=$this->pdo->query($sql)->fetchAll(PDO::FETCH_OBJ);return $this->num_rows=count($this->last_result);
   }
   $this->rows_affected=$this->pdo->exec($sql);$this->insert_id=$this->pdo->lastInsertId();return $this->rows_affected;
  }catch(Throwable $e){throw new Exception($sql.' '.$e->getMessage());}
 }
}
$wpdb=new LocalTestDb();
