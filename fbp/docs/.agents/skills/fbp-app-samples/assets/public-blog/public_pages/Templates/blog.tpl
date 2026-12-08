<main class="blog-page">
    <div class="blog-page-heading"><a href="{$blog_index_url|escape}">ブログ</a></div>
    <div class="blog-layout">
        <aside class="blog-archive" aria-label="年月別の投稿">
            {foreach $blog_archives as $archive}
                <details class="blog-month"{if $archive.key == $blog_selected_month} open{/if}>
                    <summary>{$archive.label|escape}<span class="blog-count">{$archive.posts|count}件</span></summary>
                    <ul>
                        {foreach $archive.posts as $post}
                            <li><a href="{$post.url|escape}"{if $post.selected} aria-current="page"{/if}>{$post.title|escape}</a></li>
                        {/foreach}
                    </ul>
                </details>
            {foreachelse}
                <p class="blog-empty">投稿はまだありません。</p>
            {/foreach}
        </aside>
        <div class="blog-main">
            {if $blog_post}
                <article class="blog-article">
                    <time datetime="{$blog_post.datetime|escape}">{$blog_post.date|escape}</time>
                    <h1>{$blog_post.title|escape}</h1>
                    {if $blog_post.image_url != ''}<img class="blog-photo" src="{$blog_post.image_url|escape}" alt="{$blog_post.title|escape}">{/if}
                    <div class="blog-body">{$blog_post.body|public_text nofilter}</div>
                </article>
            {else}
                <h1>ブログ</h1>
                <p class="blog-empty">公開中の投稿はまだありません。</p>
            {/if}
        </div>
    </div>
</main>
