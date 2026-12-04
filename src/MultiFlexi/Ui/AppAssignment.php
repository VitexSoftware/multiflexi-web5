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

use Ease\Html\ATag;
use Ease\Html\DivTag;
use Ease\TWB5\Table;
use Ease\TWB5\Widgets\Toggle;
use MultiFlexi\Application;
use MultiFlexi\Company;
use MultiFlexi\CompanyApp;

/**
 * MultiFlexi - Application Launch Form.
 *
 * @copyright  2015-2026 Vitex Software
 * @license    https://opensource.org/licenses/MIT MIT
 *
 * @no-named-arguments
 */
class AppAssignment extends DivTag
{
    public function __construct(Application $application, $properties = [])
    {
        $accessibleCompanyIds = array_map('intval', \MultiFlexi\Security\CompanyAccessControl::getCurrentUserAccessibleCompanies());
        $companies = new Company();
        $companiesQuery = $companies->listingQuery()->select(['id', 'name', 'logo'], true)->orderBy('name');

        if (empty($accessibleCompanyIds)) {
            $companiesQuery->where('1=0');
        } else {
            $companiesQuery->where('id IN ('.implode(',', $accessibleCompanyIds).')');
        }

        $allCompanies = $companiesQuery->fetchAll();
        $companyApp = new CompanyApp();
        $assignedQuery = $companyApp->listingQuery()->where('app_id', $application->getMyKey());

        if (empty($accessibleCompanyIds)) {
            $assignedQuery->where('1=0');
        } else {
            $assignedQuery->where('company_id IN ('.implode(',', $accessibleCompanyIds).')');
        }

        $assignedTo = $assignedQuery->fetchAll('company_id');

        $assignmentsTable = new Table(null, ['class' => 'table table-hover mb-0', 'id' => 'assignments-table']);
        $assignmentsTable->addRowHeaderColumns([_('Company'), _('Assigned')], ['class' => 'thead-light']);

        foreach ($allCompanies as $companyData) {
            $toggle = new Toggle(
                'assign['.$companyData['id'].']',
                \array_key_exists($companyData['id'], $assignedTo),
                (string) $companyData['id'],
                ['class' => 'company-assign-toggle', 'data-company-id' => $companyData['id'], 'data-app-id' => $application->getMyKey()],
            );
            $company = new Company($companyData, ['autoload' => false]);
            $logo = new CompanyLogo($company, ['height' => '32', 'class' => 'me-2 rounded']);
            $assignmentsTable->addRowColumns([
                new ATag('companyapp.php?company_id='.$companyData['id'].'&app_id='.$application->getMyKey(), [$logo, $companyData['name']]),
                $toggle,
            ]);
        }

        $csrfToken = $GLOBALS['csrfProtection']->generateToken();

        $card = new \Ease\TWB5\Card(
            new \Ease\Html\DivTag([
                new \Ease\Html\H4Tag(_('Company Assignments'), ['class' => 'card-title mb-0']),
                new \Ease\Html\SmallTag(_('Enable or disable this application for specific companies'), ['class' => 'text-muted']),
            ], ['class' => 'd-flex justify-content-between align-items-center mb-3']),
            ['class' => 'shadow-sm border-0 mt-4'],
        );

        $searchBox = new \Ease\Html\InputSearchTag('company_search', '', [
            'placeholder' => _('Search companies...'),
            'class' => 'form-control mb-3',
            'id' => 'company-search',
        ]);

        $cardBody = new \Ease\Html\DivTag([$searchBox, new \Ease\Html\DivTag($assignmentsTable, ['class' => 'table-responsive'])], ['class' => 'card-body']);
        $card->addItem($cardBody);

        WebPage::singleton()->addJavaScript(<<<'JS'
            $('#company-search').on('keyup', function() {
                var value = $(this).val().toLowerCase();
                $('#assignments-table tbody tr').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
JS);

        WebPage::singleton()->addJavaScript(<<<JS
            $('.company-assign-toggle').change(function() {
                var toggle = $(this);
                var companyId = toggle.data('company-id');
                var appId = toggle.data('app-id');
                var state = toggle.prop('checked');

                $.post('togglecompanyapp.php', {
                    company_id: companyId,
                    app_id: appId,
                    state: state,
                    csrf_token: '{$csrfToken}'
                }, function(data) {
                    if (data.result === 'success') {
                        // Success
                    } else {
                        alert('Error updating assignment');
                        toggle.bootstrapToggle(state ? 'off' : 'on', true);
                    }
                }, 'json').fail(function() {
                    alert('Request failed');
                    toggle.bootstrapToggle(state ? 'off' : 'on', true);
                });
            });
JS);

        parent::__construct($card, $properties);
    }
}
