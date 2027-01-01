{{-- Publications du membre : mêmes cartes que le fil (ui/ProfilePosts.vue). --}}
<section id="publications" class="scroll-mt-20" aria-labelledby="publications-title">
    <h2 id="publications-title" class="mb-3 font-display text-xl font-semibold text-slate-900">Publications</h2>
    <div id="profile-posts">
        <div class="card p-4" aria-busy="true">
            <p class="sr-only" role="status">Chargement des publications</p>
            <noscript><p class="text-sm text-slate-700">Active JavaScript dans ton navigateur pour voir les publications.</p></noscript>
            <div class="flex items-center gap-3" aria-hidden="true"><span class="skeleton h-10 w-10 rounded-full"></span><span class="skeleton h-4 w-40"></span></div>
            <span class="skeleton mt-4 h-4 w-full" aria-hidden="true"></span><span class="skeleton mt-2 h-4 w-2/3" aria-hidden="true"></span>
        </div>
    </div>
    <script type="application/json" id="profile-posts-data">@json($postsPayload)</script>
</section>
