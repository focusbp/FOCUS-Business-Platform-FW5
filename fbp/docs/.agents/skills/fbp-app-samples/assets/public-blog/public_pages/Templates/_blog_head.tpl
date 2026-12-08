<title>{$site_page_title|escape}</title>
<meta name="description" content="{$site_page_description|escape}">
<link rel="canonical" href="{$site_canonical_url|escape}">
<style>
{literal}
.blog-page{font-family:system-ui,sans-serif;max-width:1240px;margin:0 auto;padding:48px 28px 80px;color:#243340}
.blog-page a{color:inherit}
.blog-page-heading{font-size:15px;margin-bottom:28px;font-weight:700;color:#34665b}
.blog-layout{display:grid;grid-template-columns:260px minmax(0,1fr);gap:56px;align-items:start}
.blog-archive{border-top:3px solid #34665b;min-width:0}
.blog-archive h2{font-size:16px;font-weight:700;margin:20px 0}
.blog-month{border-bottom:1px solid #dfe7e4;padding:0}
.blog-month summary{padding:15px 0;cursor:pointer;font-weight:600;font-size:15px}
.blog-count{font-weight:400;font-size:12px;color:#687873;margin-left:12px}
.blog-month ul{list-style:none;padding:0 0 14px 18px;margin:0}
.blog-month li+li{margin-top:7px}
.blog-month a{display:block;padding:6px 9px;color:#425952;font-size:14px;line-height:1.6;overflow-wrap:anywhere;border-radius:4px;text-decoration:none}
.blog-month a:hover{background:#f0f5f3;text-decoration:underline}
.blog-month a[aria-current=page]{background:#eaf2ee;color:#214d40;font-weight:700}
.blog-article time{font-size:14px;color:#687873}
.blog-main h1{font-size:clamp(25px,3vw,36px);line-height:1.55;font-weight:700;margin:10px 0 56px;overflow-wrap:anywhere}
body.publicsite-body .publicsite-content .blog-article h1{margin-bottom:56px}
.blog-photo{display:block;max-width:100%;height:auto;max-height:720px;object-fit:contain;margin:0 auto 32px}
.blog-body{font-size:16px;line-height:2;overflow-wrap:anywhere}
.blog-empty{font-size:14px;color:#687873;line-height:1.8}
@media(max-width:700px){.blog-page{font-family:system-ui,sans-serif;padding:28px 20px 56px}.blog-layout{grid-template-columns:1fr;gap:32px}.blog-archive{order:2}.blog-main{order:1}body.publicsite-body .publicsite-content .blog-article h1{margin-bottom:40px}.blog-body{font-size:15px}}
{/literal}
</style>
