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

use Ease\TWB5\LinkButton;
use Ease\TWB5\Panel;
use Ease\TWB5\Row;
use MultiFlexi\Application;

/**
 * Description of ApplicationPanel.
 *
 * @author vitex
 *
 * @no-named-arguments
 */
class ApplicationPanel extends Panel
{
    /**
     * Cap on how many "used by" companies are rendered directly on this panel.
     */
    private const USED_BY_LIMIT = 20;
    public Row $headRow;
    private Application $application;

    /**
     * Application Panel.
     *
     * @param null|mixed $content
     * @param null|mixed $footer
     */
    public function __construct(Application $application, $content = null, $footer = null)
    {
        $this->application = $application;
        $this->headRow = new Row();

        $logoCol = $this->headRow->addColumn(2, new \Ease\Html\ATag('app.php?id='.$this->application->getMyKey(), [new AppLogo($application, ['style' => 'height: 80px', 'class' => 'img-thumbnail shadow-sm'])]));
        $logoCol->addTagClass('text-center my-auto');

        $titleCol = $this->headRow->addColumn(4, [
            new \Ease\Html\H2Tag($application->getRecordName(), ['class' => 'mb-0 text-white']),
            new \Ease\Html\SmallTag($application->getDataValue('uuid'), ['class' => 'd-block small', 'style' => 'color: rgba(255,255,255,0.6);']),
        ]);
        $titleCol->addTagClass('my-auto');

        $accessibleCompanyIds = array_map('intval', \MultiFlexi\Security\CompanyAccessControl::getCurrentUserAccessibleCompanies());
        $ca = new \MultiFlexi\CompanyApp(null);
        $usedInCompaniesQuery = $ca->listingQuery()->select(['companyapp.company_id', 'company.name', 'company.slug', 'company.logo'], true)->leftJoin('company ON company.id = companyapp.company_id')->where('app_id', $this->application->getMyKey());

        if (empty($accessibleCompanyIds)) {
            $usedInCompaniesQuery->where('1=0');
        } else {
            $usedInCompaniesQuery->where('companyapp.company_id IN ('.implode(',', $accessibleCompanyIds).')');
        }

        // Count first (cheap), then fetch only a capped page of rows: rendering every
        // company that uses this app (each pulling in CompanyRuntemplatesLinks and its
        // own queries) was previously unbounded and could exhaust memory_limit for apps
        // shared by many companies.
        $usedInCompaniesTotal = (clone $usedInCompaniesQuery)->count();
        $usedIncompanies = $usedInCompaniesQuery->orderBy('company.name')->limit(self::USED_BY_LIMIT)->fetchAll('company_id');

        if ($usedIncompanies) {
            $usedByDiv = new \Ease\Html\DivTag(null, ['class' => 'p-2 rounded shadow-sm border mf-usedby-box']);
            $usedByDiv->addItem(new \Ease\Html\SmallTag(_('Used by').': ', ['class' => 'fw-bold mb-1 d-block text-uppercase small text-secondary']));

            WebPage::singleton()->addCSS(<<<'CSS'
                .mf-usedby-box { background: rgba(255,255,255,0.12) !important; border-color: rgba(255,255,255,0.25) !important; }
                .mf-usedby-box, .mf-usedby-box * { color: rgba(255,255,255,0.9) !important; }
                .mf-usedby-box a { color: #aad4f5 !important; }
                .mf-usedby-box a:hover { color: #fff !important; }
                .mf-usedby-box .table td, .mf-usedby-box .table th { background: transparent !important; color: rgba(255,255,255,0.85) !important; }
                .mf-usedby-box .text-muted { color: rgba(255,255,255,0.55) !important; }
CSS);

            // Create compact table instead of cards
            $usedByTable = new \Ease\TWB5\Table(null, ['class' => 'table table-sm table-hover mb-0', 'style' => 'font-size: 0.85rem;']);
            // $usedByTable->addRowHeaderColumns([_('Company'), _('RunTemplates')]);

            foreach ($usedIncompanies as $companyInfo) {
                $companyInfo['id'] = $companyInfo['company_id'];
                $kumpan = new \MultiFlexi\Company($companyInfo, ['autoload' => false]);
                $calb = new CompanyAppLink($kumpan, $application);
                $crls = new \MultiFlexi\Ui\CompanyRuntemplatesLinks($kumpan, $application, [], ['class' => 'btn btn-outline-secondary btn-sm p-0 px-1', 'style' => 'font-size: 0.7rem;']);

                $usedByTable->addRowColumns([
                    [$calb, ' ', new \Ease\Html\SmallTag('('.$crls->count().')', ['class' => 'text-muted'])],
                    $crls,
                ]);
            }

            $usedByDiv->addItem($usedByTable);

            if ($usedInCompaniesTotal > \count($usedIncompanies)) {
                $usedByDiv->addItem(new \Ease\Html\SmallTag(
                    sprintf(_('+ %d more'), $usedInCompaniesTotal - \count($usedIncompanies)),
                    ['class' => 'd-block mt-1 text-muted'],
                ));
            }

            $this->headRow->addColumn(4, $usedByDiv);
        } else {
            $this->headRow->addColumn(4, '');
        }

        if ($application->getMyKey() && \MultiFlexi\Security\RbacHelpers::currentUserHasPermission('applications.delete')) {
            $runtemplateQuery = (new \MultiFlexi\RunTemplate())->getFluentPDO()->from('runtemplate')->where('app_id', $application->getMyKey());
            $runtemplateCount = $runtemplateQuery->count();

            if ($runtemplateCount > 0) {
                $removeButton = new LinkButton('#', '🪦&nbsp;'._('Remove'), 'outline-danger btn-sm shadow-sm disabled', [
                    'aria-disabled' => 'true',
                    'tabindex' => '-1',
                    'title' => sprintf(_('%d RunTemplate(s) must be removed before deleting this application'), $runtemplateCount),
                ]);
            } else {
                // Always target app.php explicitly: this panel is also embedded on
                // runtemplate.php and other pages, where a relative '?id=...' link
                // would resolve against that page instead and delete the wrong thing.
                $removeButton = new LinkButton('app.php?id='.$application->getMyKey().'&action=delete', '🪦&nbsp;'._('Remove'), 'outline-danger btn-sm shadow-sm');
            }

            $actionCol = $this->headRow->addColumn(2, $removeButton);
            $actionCol->addTagClass('text-end my-auto');
        }

        parent::__construct($this->headRow, 'default', $content, $footer);
    }

    #[\Override]
    public function finalize(): void
    {
        $this->footer->addItem(new LinkButton('jobs.php?app_id='.$this->application->getMyKey(), '🧑‍💻&nbsp;'._('App Jobs'), 'secondary btn-lg', ['title' => _('View application jobs'), 'id' => 'appjobsbutton']));
        parent::finalize();
    }
}
