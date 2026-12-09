<?php if (!empty($pagination) && (int) $pagination['total'] > 1): ?>
<style>
.pagination { display:flex; flex-wrap:wrap; justify-content:center; align-items:center; gap:8px; margin:22px 0 }
.pagination a,.pagination span { display:inline-flex; min-width:38px; min-height:38px; align-items:center; justify-content:center; padding:8px 12px; border:1px solid var(--line,#e8eaf0); border-radius:10px; background:#fff; color:var(--ink,#172b4d); text-decoration:none }
.pagination a:hover,.pagination .current { background:var(--purple,#7138c7); border-color:var(--purple,#7138c7); color:#fff }
</style>
<?php
$paginationParams = $pagination['params'] ?? [];
$currentPage = (int) $pagination['current'];
$totalPages = (int) $pagination['total'];
?>
<nav class="pagination" aria-label="Pagination">
<?php if ($currentPage > 1): $paginationParams['page'] = $currentPage - 1; ?>
<a href="?<?= htmlspecialchars(http_build_query($paginationParams), ENT_QUOTES, 'UTF-8') ?>" aria-label="Page précédente">←</a>
<?php endif; ?>
<?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
<?php if ($pageNumber === $currentPage): ?>
<span class="current" aria-current="page"><?= $pageNumber ?></span>
<?php else: $paginationParams['page'] = $pageNumber; ?>
<a href="?<?= htmlspecialchars(http_build_query($paginationParams), ENT_QUOTES, 'UTF-8') ?>"><?= $pageNumber ?></a>
<?php endif; ?>
<?php endfor; ?>
<?php if ($currentPage < $totalPages): $paginationParams['page'] = $currentPage + 1; ?>
<a href="?<?= htmlspecialchars(http_build_query($paginationParams), ENT_QUOTES, 'UTF-8') ?>" aria-label="Page suivante">→</a>
<?php endif; ?>
</nav>
<?php endif; ?>
