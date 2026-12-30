<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$navItems = [
    ['Dashboard', '/InventoryMS/index.php', 'index.php'],
    ['Products', '/InventoryMS/products/index.php', 'products'],
    ['Categories', '/InventoryMS/categories/index.php', 'categories'],
    ['Suppliers', '/InventoryMS/suppliers/index.php', 'suppliers'],
    ['New sale', '/InventoryMS/sales/create.php', 'create.php'],
    ['Sales history', '/InventoryMS/sales/index.php', 'sales'],
    ['Reports', '/InventoryMS/reports/index.php', 'reports']
];
if (($_SESSION['user_type'] ?? '') === 'admin') $navItems[] = ['Users', '/InventoryMS/auth/users.php', 'users'];
$section = basename(dirname($_SERVER['SCRIPT_NAME']));
$activeKey = in_array($currentPage, ['users.php', 'user_form.php'], true) ? 'users' : ($section === 'InventoryMS' ? 'index.php' : ($section === 'sales' ? ($currentPage === 'create.php' ? 'create.php' : 'sales') : $section));
$pageTitles = ['index.php' => 'Dashboard', 'create.php' => ($section === 'sales' ? 'Record a sale' : ($section === 'products' ? 'Add product' : 'Add supplier')), 'edit.php' => 'Edit details'];
$pageTitle = $pageTitle ?? ($pageTitles[$currentPage] ?? ucfirst($section));
$pageSubtitle = $pageSubtitle ?? 'Inventory management';
?>
<style>
    body { padding: 5.5rem 2rem 2rem 17rem !important; background-color: #f4f7fb !important; font-family: ui-sans-serif, system-ui, sans-serif; }
    input:not([type=checkbox]):not([type=radio]), select, textarea { border-radius: .75rem !important; border-color: #cbd5e1 !important; }
    button, a { transition: color .15s ease, background-color .15s ease, box-shadow .15s ease; }
    .ims-sidebar { position: fixed; z-index: 30; inset: 0 auto 0 0; width: 15rem; }
    .ims-topbar { position: fixed; z-index: 20; top: 0; right: 0; left: 15rem; height: 4.5rem; }
    @media (max-width: 767px) {
        body { padding: 7.5rem 1rem 1.5rem !important; }
        .ims-sidebar { display: none; }
        .ims-topbar { left: 0; height: 4rem; }
        .ims-mobile-nav { position: fixed; z-index: 19; top: 4rem; left: 0; right: 0; display: flex; overflow-x: auto; gap: .4rem; padding: .6rem .75rem; background: #fff; border-bottom: 1px solid #e2e8f0; }
    }
</style>
<aside class="ims-sidebar bg-slate-950 text-slate-100 flex flex-col">
    <a href="/InventoryMS/index.php" class="px-6 py-6 border-b border-white/10">
        <div class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-xl bg-blue-500 text-lg font-bold">I</span><div><div class="font-bold tracking-wide">INVENTORY</div><div class="text-xs text-slate-400">Management system</div></div></div>
    </a>
    <div class="px-5 pt-6 pb-2 text-[11px] font-semibold uppercase tracking-[.18em] text-slate-500">Workspace</div>
    <nav class="space-y-1 px-3">
        <?php foreach ($navItems as [$label, $url, $key]): $isActive = ($activeKey === $key || ($key === 'products' && $section === 'products') || ($key === 'categories' && $section === 'categories') || ($key === 'suppliers' && $section === 'suppliers') || ($key === 'sales' && $section === 'sales' && $currentPage !== 'create.php')); ?>
            <a href="<?=$url?>" class="flex items-center rounded-xl px-4 py-3 text-sm font-medium transition <?=$isActive ? 'bg-blue-600 text-white shadow-lg shadow-blue-950/30' : 'text-slate-300 hover:bg-white/10 hover:text-white'?>"><?=$label?></a>
        <?php endforeach; ?>
    </nav>
    <div class="mt-auto border-t border-white/10 p-4">
        <div class="rounded-xl bg-white/5 px-4 py-3"><div class="text-xs text-slate-500">Signed in as</div><div class="mt-1 truncate text-sm font-medium text-slate-200"><?=htmlspecialchars($_SESSION['full_name'] ?? 'Staff member')?></div></div>
    </div>
</aside>
<header class="ims-topbar flex items-center justify-between border-b border-slate-200 bg-white/95 px-5 md:px-8">
    <div><h1 class="text-lg font-bold text-slate-900">Inventory Management</h1><p class="hidden text-xs text-slate-500 sm:block"><?=htmlspecialchars($pageTitle)?> · <?=htmlspecialchars($pageSubtitle)?></p></div>
    <div class="flex items-center gap-2 sm:gap-3"><span class="hidden h-9 w-9 place-items-center rounded-full bg-blue-100 text-sm font-bold text-blue-700 sm:grid"><?=strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1))?></span><span class="hidden max-w-40 truncate text-sm font-medium text-slate-700 sm:inline"><?=htmlspecialchars($_SESSION['full_name'] ?? 'Staff member')?></span><a href="/InventoryMS/auth/logout.php" class="rounded-lg bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 sm:text-sm">Sign out</a></div>
</header>
<nav class="ims-mobile-nav md:hidden">
    <?php foreach ($navItems as [$label, $url, $key]): $isActive = ($activeKey === $key || ($key === 'products' && $section === 'products') || ($key === 'categories' && $section === 'categories') || ($key === 'suppliers' && $section === 'suppliers') || ($key === 'sales' && $section === 'sales' && $currentPage !== 'create.php')); ?>
        <a href="<?=$url?>" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold <?=$isActive ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600'?>"><?=$label?></a>
    <?php endforeach; ?>
</nav>
<script id="inventorySpaLoader" src="/InventoryMS/includes/app.js"></script>
