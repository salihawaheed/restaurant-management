<?php
declare(strict_types=1);

$adminCurrentFile = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
$adminNavItems = [
    ['file' => 'dashboard.php',          'label' => 'Dashboard & Reports', 'badge' => 'Overview'],
    ['file' => 'manage-orders.php',      'label' => 'Manage Orders',       'badge' => 'COD'],
    ['file' => 'manage-menu.php',        'label' => 'Manage Menu (70+)',   'badge' => '7 Cats'],
    ['file' => 'manage-reservations.php','label' => 'Manage Reservations', 'badge' => 'Tables'],
    ['file' => 'manage-customers.php',   'label' => 'Manage Customers',    'badge' => 'CRM'],
    ['file' => 'messages.php',           'label' => 'Contact Messages',    'badge' => 'Inbox'],
];
?>
<style>
    .admin-shell {
        display: grid;
        grid-template-columns: 265px 1fr;
        min-height: 78vh;
        gap: 0;
    }

    .admin-sidebar {
        background: linear-gradient(180deg, var(--emerald-deep) 0%, #0F291E 100%);
        color: var(--ivory);
        padding: 28px 18px;
        border-right: 1px solid rgba(232, 220, 200, 0.14);
    }

    .admin-brand-box {
        padding: 0 8px 20px;
        margin-bottom: 18px;
        border-bottom: 1px solid rgba(232, 220, 200, 0.16);
    }

    .admin-nav-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .admin-nav-link {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 11px 14px;
        border-radius: var(--radius-sm);
        color: var(--champagne);
        font-size: 0.9rem;
        font-weight: 500;
        transition: var(--transition);
    }

    .admin-nav-link:hover {
        background-color: rgba(252, 249, 243, 0.10);
        color: var(--ivory);
    }

    .admin-nav-link.active {
        background-color: var(--terracotta);
        color: var(--ivory);
        font-weight: 700;
        box-shadow: var(--shadow-sm);
    }

    .admin-nav-badge {
        font-size: 0.7rem;
        padding: 2px 8px;
        border-radius: var(--radius-pill);
        background-color: rgba(252, 249, 243, 0.16);
        color: var(--ivory);
    }

    .admin-main {
        background-color: var(--cream);
        padding: 32px;
        min-width: 0;
    }

    .admin-top-bar {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        margin-bottom: 26px;
        padding-bottom: 16px;
        border-bottom: 1px solid var(--border-soft);
    }

    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 16px;
        margin-bottom: 32px;
    }

    .kpi-card {
        background-color: var(--ivory);
        border: 1px solid var(--border-soft);
        border-radius: var(--radius-md);
        padding: 20px 18px;
        box-shadow: var(--shadow-sm);
        border-top: 4px solid var(--emerald-deep);
    }

    .kpi-card.accent-terracotta {
        border-top-color: var(--terracotta);
    }

    .kpi-card.accent-olive {
        border-top-color: var(--olive);
    }

    .kpi-label {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--ink-muted);
        margin-bottom: 6px;
    }

    .kpi-value {
        font-family: var(--font-display);
        font-size: 1.85rem;
        font-weight: 700;
        color: var(--emerald-deep);
        line-height: 1.15;
    }

    @media (max-width: 1200px) {
        .kpi-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 920px) {
        .admin-shell {
            grid-template-columns: 1fr;
        }
        .admin-sidebar {
            padding: 18px;
        }
        .admin-nav-list {
            flex-direction: row;
            flex-wrap: wrap;
        }
        .admin-main {
            padding: 22px 16px;
        }
        .kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 540px) {
        .kpi-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<aside class="admin-sidebar" aria-label="Admin Sidebar Navigation">
    <div class="admin-brand-box">
        <span class="section-eyebrow" style="color: var(--champagne); margin-bottom: 4px;">Direct Operations</span>
        <h2 style="color: var(--ivory); font-size: 1.65rem; margin: 0 0 4px;">Admin Panel</h2>
        <span style="font-size: 0.78rem; color: var(--champagne);">Zaytoon &amp; Veranda Management</span>
    </div>

    <ul class="admin-nav-list">
        <?php foreach ($adminNavItems as $nav): ?>
            <?php $isActive = ($adminCurrentFile === $nav['file']); ?>
            <li>
                <a href="<?= e($nav['file']) ?>" class="admin-nav-link <?= $isActive ? 'active' : '' ?>">
                    <span><?= e($nav['label']) ?></span>
                    <span class="admin-nav-badge"><?= e($nav['badge']) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <div style="margin-top: 28px; padding-top: 18px; border-top: 1px solid rgba(232, 220, 200, 0.16);">
        <a href="../index.php" class="btn btn-outline-ivory btn-sm" style="width: 100%;">
            &larr; View Public Website
        </a>
    </div>
</aside>