<?php
// Isolated real FFM; no app data or OAuth credentials are changed.
// Usage: php test_public_blog.php <framework-fbp-root> <temporary-workspace>
$web=$argv[1]; $root=$argv[2].'/blog-mcp-'.bin2hex(random_bytes(5));
putenv('FBP_FFM_LOG_DISABLE=1');
require_once $web.'/lib/fixed_file_manager/fixed_file_manager.php';
require_once $web.'/interface/McpSubjectInterface.php';
require_once $web.'/interface/McpActionInterface.php';
require_once $web.'/interface/McpFunctionInterface.php';
foreach (['list','get','create','update','delete'] as $a) require_once dirname(__DIR__).'/assets/public-blog/mcp_blog_'.$a.'/mcp_blog_'.$a.'.php';
class Controller {
    private array $dbs=[]; public string $channel='mcp';
    function __construct(public string $root) {}
    function db($name,$class='common') { return $this->dbs[$class.'/'.$name]??=new fixed_file_manager($name,$this->root.'/'.$class.'/data',$this->root.'/'.$class.'/fmt'); }
    public array $assigned=[]; public array $query=[]; public bool $notFound=false;
    function GET($key){return $this->query[$key]??null;}
    function decrypt($value){return base64_decode($value,true);}
    function assign($key,$value){$this->assigned[$key]=$value;}
    function res_not_found(){$this->notFound=true;}
    function show_public_pages(...$args){}
    function get_dsp_channel(){return $this->channel;}
    function encrypt($v){return base64_encode($v);}
    function get_APP_URL($c,$f,$p=[]){return '/'.$c.'*'.$f.'?'.http_build_query($p);}
    function save_file($name,$data){file_put_contents($this->root.'/uploads/'.$name,$data);}
    function delete_file($id){$db=$this->db('file','upload');$row=$db->get($id);foreach(['path','path_th'] as $key)if(!empty($row[$key])&&is_file($this->root.'/uploads/'.$row[$key]))unlink($this->root.'/uploads/'.$row[$key]);$db->delete($id);}
    function close(){foreach($this->dbs as $db)$db->close();$this->dbs=[];}
}
require_once dirname(__DIR__).'/assets/public-blog/public_pages/blog_pages.php';
class BlogPageProbe { use public_blog_pages; }
class Controller_class extends Controller {static function getInstance(){return null;}}
function check($ok,$m){if(!$ok)throw new RuntimeException($m);}
function deny($fn,$reason){try{$fn();}catch(Throwable $e){check(str_contains($e->getMessage(),$reason),'wrong refusal: '.$e->getMessage());return;}throw new RuntimeException('Expected rejection: '.$reason);}
function removeTree($p){foreach(array_diff(scandir($p),['.','..']) as $n){$f=$p.'/'.$n;is_dir($f)?removeTree($f):unlink($f);}rmdir($p);}
foreach(['common','user','upload'] as $c){mkdir($root.'/'.$c.'/data',0777,true);mkdir($root.'/'.$c.'/fmt');}
mkdir($root.'/uploads');
file_put_contents($root.'/common/fmt/site_blog.fmt', "id,24,N\nposted_at,15,N\ntitle,900,T\nimage,24,T\nbody,60000,T\nstatus,24,N\n");
copy($web.'/app/upload/fmt/file.fmt',$root.'/upload/fmt/file.fmt');
file_put_contents($root.'/user/fmt/user.fmt',"id,24,N\nstatus,24,N\ntype,24,N\n");
$ctl=new Controller($root);
try {
    foreach([[0,0],[0,1],[1,0]] as [$status,$type]){$r=['status'=>$status,'type'=>$type];$ctl->db('user','user')->insert($r);}
    $admin=new McpSubject('fbp_user',1);
    $call=function($a,$args=[],$subject=null)use($ctl,$admin){$class='mcp_blog_'.$a;return (new $class)->execute($ctl,new McpFunctionRequest([],$args,$subject??$admin))->toStructuredContent()['data'];};
    foreach([new McpSubject('custom',1),new McpSubject('fbp_user',2),new McpSubject('fbp_user',3)] as $s)deny(fn()=>$call('list',[],$s),'管理者');
    $ctl->channel='admin';deny(fn()=>$call('list'),'認証');$ctl->channel='mcp';
    $args=['title'=>'テストABC','body'=>'本文検索対象','posted_at'=>'2026-12-01 09:00:00','confirm'=>true];
    deny(fn()=>$call('create',array_replace($args,['confirm'=>false])),'confirm');
    deny(fn()=>$call('create',array_replace($args,['posted_at'=>'2026-02-30 09:00:00'])),'投稿日時');
    $r=$call('create',$args)['item'];$id=$r['id'];check($r['status']===0&&$r['detail_url']==='','draft default');
    check($call('list',['search'=>'abc','status'=>0])['total']===1,'case insensitive title search');
    check($call('list',['search'=>'検索対象'])['total']===1,'body search');
    check($call('list',['offset'=>1])['items']===[],'pagination');
    $image=imagecreatetruecolor(2,2);ob_start();imagepng($image);$png=ob_get_clean();imagedestroy($image);
    $r=$call('update',['id'=>$id,'status'=>1,'image_base64'=>base64_encode($png),'confirm'=>true])['item'];
    check($r['has_image']&&$r['image_url']!==''&&$r['posted_at']===$args['posted_at'],'image/public URL/date');
    deny(fn()=>$call('update',['id'=>$id,'title'=>'','confirm'=>true]),'title');
    deny(fn()=>$call('update',['id'=>$id,'status'=>2,'confirm'=>true]),'status');
    deny(fn()=>$call('update',['id'=>$id,'source_key'=>'overwrite','confirm'=>true]),'入力');
    deny(fn()=>$call('update',['id'=>$id,'confirm'=>true]),'変更する');
    $call('update',['id'=>$id,'posted_at'=>'2099-01-01 00:00:00','confirm'=>true]);
    check($call('get',['id'=>$id])['item']['detail_url']==='','future URLs hidden');
    $call('update',['id'=>$id,'remove_image'=>true,'confirm'=>true]);
    check(count($ctl->db('file','upload')->getall())===0,'image cleanup');
    deny(fn()=>$call('delete',['id'=>$id]),'confirm');
    $call('delete',['id'=>$id,'confirm'=>true]);
    deny(fn()=>$call('get',['id'=>$id]),'見つかりません');
    $live=$call('create',array_replace($args,['status'=>1]))['item'];
    $draft=$call('create',$args)['item'];
    $future=$call('create',array_replace($args,['status'=>1,'posted_at'=>'2099-01-01 00:00:00']))['item'];
    $page=new BlogPageProbe();$page->blog($ctl);
    check($ctl->assigned['blog_post']['title']===$live['title'],'public latest post');
    check(array_sum(array_map(fn($m)=>count($m['posts']),$ctl->assigned['blog_archives']))===1,'public archive excludes draft/future');
    check($ctl->assigned['site_canonical_url']===$live['detail_url'],'canonical matches selected post');
    foreach([$draft['id'],$future['id'],999999] as $hidden){
        $ctl->query=['id'=>base64_encode((string)$hidden)];
        foreach(['blog','blog_image'] as $method){$ctl->notFound=false;$page->$method($ctl);check($ctl->notFound,'hidden post/photo returns 404');}
    }
    $ctl->query=['id'=>'invalid'];$ctl->notFound=false;$page->blog($ctl);check($ctl->notFound,'invalid id returns 404');
    echo "PASS: real FFM CRUD/search, permissions, confirmation, dates, draft/future URLs, photos, unknown-field rejection, public archive/canonical and hidden post/photo 404\n";
} finally {$ctl->close();removeTree($root);}
