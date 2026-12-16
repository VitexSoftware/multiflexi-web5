<?php

declare(strict_types=1);

/**
 * This file is part of the MultiFlexi package
 *
 * https://multiflexi.eu/
 *
 * (c) Vítězslav Dvořák <http://vitexsoftware.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace MultiFlexi\Ui;

require_once './init.php';

$oPage = WebPage::singleton();
$oPage->onlyForLogged();

$stateFilter = $oPage->getRequestValue('state') ?: 'all';
$runtemplateId = (int) ($oPage->getRequestValue('runtemplate_id') ?: 0) ?: null;
$appTags = \MultiFlexi\AppTags::fromRequest();

$stateLabels = [
    'all' => _('Tasks Overview'),
    'fulfilled' => _('Fulfilled Tasks'),
    'fulfilled_late' => _('Fulfilled Late Tasks'),
    'failed' => _('Failed Tasks'),
    'missed' => _('Missed Tasks'),
    'open' => _('Active Tasks'),
    'running' => _('Running Tasks'),
];
$pageTitle = $stateLabels[$stateFilter] ?? _('Tasks Overview');

$oPage->setBreadcrumb([
    _('Administration') => 'users.php',
    $pageTitle => '',
]);
$oPage->addItem(new PageTop($pageTitle));

// ── Metric cards ──────────────────────────────────────────────────────────────
$oPage->container->addItem(new TaskMetricsCards());

// ── Charts row ────────────────────────────────────────────────────────────────
$chartsRow = new \Ease\TWB5\Row();
$chartsRow->addColumn(8, new TaskSuccessChart());
$chartsRow->addColumn(4, new TaskStateChart());
$oPage->container->addItem($chartsRow);

// ── State filter pills ────────────────────────────────────────────────────────
$filterBar = new \Ease\Html\DivTag(null, ['class' => 'mb-3 d-flex flex-wrap gap-2 align-items-center']);
$filterBar->addItem(new \Ease\Html\SpanTag(_('Filter:'), ['class' => 'fw-semibold me-1']));

$pills = [
    'all' => ['secondary', '<i class="fas fa-list"></i> '._('All')],
    'open' => ['info', '<i class="fas fa-play"></i> '._('Active')],
    'fulfilled' => ['success', '<i class="fas fa-circle-check"></i> '._('Fulfilled')],
    'fulfilled_late' => ['warning', '<i class="fas fa-clock"></i> '._('Late')],
    'failed' => ['danger', '<i class="fas fa-circle-xmark"></i> '._('Failed')],
    'missed' => ['dark', '<i class="fas fa-ban"></i> '._('Missed')],
];

foreach ($pills as $state => $pill) {
    [$colour, $label] = $pill;
    $href = 'tasks.php?state='.$state.($runtemplateId ? '&runtemplate_id='.$runtemplateId : '').\MultiFlexi\AppTags::queryFragment();
    $isActive = ($stateFilter === $state);
    $cls = 'btn btn-sm btn-'.($isActive ? '' : 'outline-').$colour;
    $filterBar->addItem(new \Ease\Html\ATag($href, $label, ['class' => $cls]));
}

$oPage->container->addItem($filterBar);

// Narrow tasks to applications having all selected tags (?apptags=A,B)
$oPage->container->addItem(new AppTagFilterBar($appTags));

// ── RunTemplate filter notice ─────────────────────────────────────────────────
if ($runtemplateId) {
    $rt = new \MultiFlexi\RunTemplate($runtemplateId);
    $rtName = htmlspecialchars($rt->getRecordName() ?: '#'.$runtemplateId);
    $clearHref = 'tasks.php?state='.$stateFilter.\MultiFlexi\AppTags::queryFragment();
    $oPage->container->addItem(new \Ease\TWB5\Alert(
        'info',
        sprintf(_('Filtered to RunTemplate: <strong>%s</strong>'), $rtName)
        .' &nbsp;<a href="'.$clearHref.'" class="alert-link">'._('Remove filter').'</a>',
    ));
}

// ── Tasks table ───────────────────────────────────────────────────────────────
$oPage->container->addItem(new TasksTable($stateFilter, $runtemplateId, $appTags));

// ── CSS ───────────────────────────────────────────────────────────────────────
$oPage->addCSS(DashboardStyles::getStyles());

$oPage->addItem(new PageBottom());
$oPage->draw();
