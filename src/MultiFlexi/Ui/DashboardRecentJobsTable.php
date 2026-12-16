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

/**
 * Dashboard recent jobs table widget.
 *
 * @author Vítězslav Dvořák <info@vitexsoftware.cz>
 * @copyright 2023-2026 Vitex Software
 */
class DashboardRecentJobsTable extends \Ease\Html\DivTag
{
    /**
     * Cache of Application objects used to resolve exit code descriptions.
     *
     * @var array<int, \MultiFlexi\Application>
     */
    private array $appCache = [];

    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();

        $this->addItem(new \Ease\Html\H4Tag(_('Recent Jobs (Last 20)')));

        try {
            $jobber = new \MultiFlexi\Job();

            // First get scheduled jobs count to calculate queue positions
            $scheduledCounts = [];
            $scheduler = new \MultiFlexi\Scheduler();
            $queueItems = $scheduler->listingQuery()
                ->select('schedule.job, schedule.after')
                ->orderBy('schedule.after ASC')
                ->fetchAll();

            foreach ($queueItems as $index => $item) {
                $scheduledCounts[$item['job']] = $index + 1; // Position in queue (1-based)
            }

            $recentJobs = $jobber->getFluentPDO()
                ->from('job')
                ->select('job.id, job.begin, job.end, job.exitcode, job.app_id, job.company_id, job.runtemplate_id, job.launched_by, job.schedule, apps.name as app_name, company.name as company_name, runtemplate.name as runtemplate_name, user.login as user_login, user.enabled as user_enabled, user.firstname, user.lastname, schedule.id as schedule_id, schedule.after as schedule_after')
                ->leftJoin('apps ON apps.id = job.app_id')
                ->leftJoin('company ON company.id = job.company_id')
                ->leftJoin('runtemplate ON runtemplate.id = job.runtemplate_id')
                ->leftJoin('user ON user.id = job.launched_by')
                ->leftJoin('schedule ON schedule.job = job.id')
                ->orderBy('job.id DESC')
                ->limit(20)
                ->fetchAll();

            if (!empty($recentJobs)) {
                $table = new \Ease\TWB5\Table();
                $table->addRowHeaderColumns([_('ID'), _('Application'), _('Company'), _('RunTemplate'), _('User'), _('Started'), _('Finished'), _('Status')]);

                foreach ($recentJobs as $job) {
                    $statusBadge = '';

                    if ($job['exitcode'] === null) {
                        if ($job['begin'] && !$job['end']) {
                            $statusBadge = new \Ease\TWB5\Badge('▶️ '._('Running'), 'primary');
                        } else {
                            // Job not started yet - check if scheduled
                            if ($job['schedule_id']) {
                                // Has schedule entry - waiting in queue
                                $queuePosition = $scheduledCounts[$job['id']] ?? '?';
                                $totalInQueue = \count($scheduledCounts);
                                $statusBadge = new \Ease\TWB5\Badge(sprintf('<i class="fas fa-calendar-days"></i> #%s/%s %s', $queuePosition, $totalInQueue, _('in queue')), 'info');
                            } else {
                                // No schedule entry - orphaned job (queue was cleared) - make it clickable
                                $orphanedLink = new \Ease\Html\ATag('reschedule.php?job_id='.$job['id'], '<i class="fas fa-triangle-exclamation"></i> '._('Orphaned'), ['class' => 'badge text-bg-warning', 'style' => 'text-decoration: none;', 'title' => _('Click to re-schedule this job')]);
                                $statusBadge = $orphanedLink;
                            }
                        }
                    } elseif ((int) $job['exitcode'] === 0) {
                        $statusBadge = new \Ease\TWB5\Badge('<i class="fas fa-check"></i> '._('Success'), 'success');
                    } else {
                        $exitCodeDescription = $this->exitCodeDescription((int) $job['app_id'], $job['exitcode']);
                        $statusBadge = new \Ease\TWB5\Badge('<i class="fas fa-xmark"></i> '._('Failed').' ('.$job['exitcode'].')', 'danger', '' !== $exitCodeDescription ? ['title' => $exitCodeDescription] : []);
                    }

                    // Create links with emoticons
                    $appLink = $job['app_id'] && $job['app_name']
                        ? new \Ease\Html\ATag('app.php?id='.$job['app_id'], '<i class="fas fa-puzzle-piece"></i> '.$job['app_name'])
                        : '-';
                    $companyLink = $job['company_id'] && $job['company_name']
                        ? new \Ease\Html\ATag('company.php?id='.$job['company_id'], '<i class="fas fa-building"></i> '.$job['company_name'])
                        : '-';

                    if ($job['runtemplate_id'] && $job['runtemplate_name']) {
                        $runtemplateLink = new \Ease\Html\ATag('runtemplate.php?id='.$job['runtemplate_id'], '<i class="fas fa-flask"></i> '.$job['runtemplate_name']);
                    } elseif ($job['runtemplate_id']) {
                        // RunTemplate was deleted but job still references it
                        $runtemplateLink = new \Ease\Html\SpanTag('#'.$job['runtemplate_id'].' '._('(deleted)'), ['class' => 'text-muted']);
                    } else {
                        $runtemplateLink = '-';
                    }

                    // User display with type icon
                    if ($job['launched_by'] && $job['user_login']) {
                        $isWebUser = (bool) $job['user_enabled'];
                        $userIcon = $isWebUser ? '<i class="fas fa-user"></i>' : '<i class="fas fa-display"></i>'; // Web user vs CLI/OS user
                        $userName = trim($job['firstname'].' '.$job['lastname']) ?: $job['user_login'];
                        $userLink = new \Ease\Html\ATag('user.php?id='.$job['launched_by'], $userIcon.' '.$userName);
                    } else {
                        $userLink = new \Ease\Html\SmallTag('⏰');
                    }

                    $table->addRowColumns([
                        new \Ease\Html\ATag('job.php?id='.$job['id'], '<i class="fas fa-flag-checkered"></i> '.$job['id']),
                        $appLink,
                        $companyLink,
                        $runtemplateLink,
                        $userLink,
                        $job['begin'] ? (new \DateTime($job['begin']))->format('Y-m-d H:i:s') : '-',
                        $job['end'] ? (new \DateTime($job['end']))->format('Y-m-d H:i:s') : '-',
                        $statusBadge,
                    ]);
                }

                $this->addItem($table);
            } else {
                $this->addItem(new \Ease\TWB5\Badge(_('No recent jobs'), 'info'));
            }
        } catch (\Exception $e) {
            $this->addItem(new \Ease\TWB5\Badge(_('Error loading recent jobs: ').$e->getMessage(), 'danger'));
        }
    }

    /**
     * Localized description of a job exit code as declared by the given application.
     *
     * @param mixed $exitCode
     */
    private function exitCodeDescription(int $appId, $exitCode): string
    {
        if ($exitCode === null || $appId <= 0) {
            return '';
        }

        if (!isset($this->appCache[$appId])) {
            $this->appCache[$appId] = new \MultiFlexi\Application($appId);
        }

        return $this->appCache[$appId]->exitCodeDescription((int) $exitCode);
    }
}
