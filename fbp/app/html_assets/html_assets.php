<?php
require_once __DIR__.'/../../lib/HtmlAssets.php';
require_once __DIR__.'/../../lib/HtmlAssetStorage.php';
class html_assets {
    private $db;
    function __construct(Controller $ctl) {
        if(!$ctl->verify_management_session()||!($ctl->is_app_admin()||$ctl->has_developer_permission())) throw new RuntimeException('開発権限が必要です。');
        $this->db=$ctl->db('html_assets','html_assets');
    }
    public static function configure_storage(string $sourceRoot): array {
        if(PHP_SAPI!=='cli')throw new RuntimeException('CLI only');
        ReleaseDefinitionPolicy::assertEditable(dirname(__DIR__,3).'/classes/data');
        return HtmlAssetStorage::configure(dirname(__DIR__,3),$sourceRoot);
    }
    function page(Controller $ctl) {
        $rows=$this->db->getall('sort',SORT_ASC);
        foreach($rows as &$row){try{HtmlAssets::validate($row,dirname(__DIR__,3));$row['check']='確認済み';}catch(DomainException $e){$row['check']=$e->getMessage();}}
        unset($row);
        try{HtmlAssetStorage::sourceRoot(dirname(__DIR__,3));$storage='アップロード可能';}catch(DomainException $e){$storage=$e->getMessage();}
        $ctl->assign('asset_storage_status',$storage);
        $ctl->assign('asset_items',$rows);$ctl->assign('asset_options',HtmlAssets::options());
        $ctl->reload_area('#tabs-html-assets','index.tpl');
    }
    function edit(Controller $ctl) {
        $id=(int)$ctl->POST('id');
        $row=$id?$this->db->get($id):['id'=>0,'asset_key'=>'','title'=>'','kind'=>'js','source'=>'app','path'=>'','version'=>'','license'=>'','group_name'=>'','sort'=>100,'enabled'=>0,'loading'=>'defer','reason'=>''];
        if(!$row)throw new DomainException('登録が見つかりません。');
        $ctl->assign('asset_data',$row);$ctl->assign('asset_options',HtmlAssets::options());
        $ctl->show_multi_dialog('html_assets_edit','form.tpl','HTML読み込みファイル',800,true,true);
    }
    function save(Controller $ctl) {
        ReleaseDefinitionPolicy::assertEditable($ctl->dirs->datadir);
        try{
            $row=HtmlAssets::normalize($ctl->POST());
            $upload=$_FILES['asset_file']??null;
            $hasUpload=is_array($upload)&&($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
            if($hasUpload && $row['source']!=='app')throw new DomainException('外部配信ではファイルをアップロードできません。');
            if($hasUpload)$row['path']='';
            HtmlAssets::validate($row,dirname(__DIR__,3),$hasUpload);
            if($row['id']) {
                $existing=$this->db->get($row['id']);
                if(!$existing)throw new DomainException('登録が見つかりません。');
                if($existing['asset_key']!==$row['asset_key'])throw new DomainException('登録後の識別名は変更できません。新規登録してください。');
            }
            foreach($this->db->getall() as $other)if((int)$other['id']!==$row['id']&&($other['asset_key']===$row['asset_key']||(!$hasUpload&&$other['source']===$row['source']&&$other['path']===$row['path'])))throw new DomainException('識別名またはファイルが登録済みです。');
            if($hasUpload)$row['path']=HtmlAssetStorage::store($upload,$row['asset_key'],$row['kind'],dirname(__DIR__,3));
            HtmlAssets::validate($row,dirname(__DIR__,3));
            if($row['id'])$this->db->update($row);else {unset($row['id']);$this->db->insert($row);}
        }catch(DomainException $e){$ctl->res_error_message('asset_form',$e->getMessage());return;}
        $ctl->close_multi_dialog('html_assets_edit');$this->page($ctl);
    }
    function delete(Controller $ctl) {
        $row=$this->db->get((int)$ctl->POST('id'));if(!$row)throw new DomainException('登録が見つかりません。');
        $ctl->assign('asset_data',$row);$ctl->show_multi_dialog('html_assets_delete','delete.tpl','登録削除',520,true,true);
    }
    function delete_exe(Controller $ctl) {
        ReleaseDefinitionPolicy::assertEditable($ctl->dirs->datadir);
        $this->db->delete((int)$ctl->POST('id'));$ctl->close_multi_dialog('html_assets_delete');$this->page($ctl);
    }
}
