<x-filament-panels::page>

    {{-- ═══════════════════════════════════════════════════════════════════════
         POST-CREATE PRACTICE GUIDANCE
    ═══════════════════════════════════════════════════════════════════════ --}}
    @if($this->isJustCreated())
    <div
        x-data="{ show: true }"
        x-show="show"
        x-transition
        class="rounded-lg border border-green-200 bg-green-50 p-4 dark:border-green-700 dark:bg-green-900/20"
    >
        <div class="flex items-start justify-between gap-4">
            <div class="flex-1">
                <p class="font-semibold text-green-800 dark:text-green-200">🎉 Your API App is ready! Practice using it:</p>
                <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm text-green-700 dark:text-green-300">
                    <li>Scroll to <strong>API Docs</strong> below and find an endpoint</li>
                    <li>Copy a cURL example and paste it in your terminal</li>
                    <li>Or use the <strong>Test Console</strong> section to send a request directly</li>
                    <li>Check the <strong>API Logs</strong> to see your request logged</li>
                    <li>Come back and add more Data Models or Features anytime</li>
                </ol>
            </div>
            <button type="button" @click="show = false" class="text-green-600 hover:text-green-800 dark:text-green-400 dark:hover:text-green-200">
                <x-heroicon-o-x-mark class="h-5 w-5" />
            </button>
        </div>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         WORKSPACE HEADER
    ═══════════════════════════════════════════════════════════════════════ --}}
    <x-filament::section>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex flex-col gap-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xl font-bold text-gray-900 dark:text-white">
                        {{ $this->getApp()->name }}
                    </span>
                    <x-filament::badge :color="$this->getApp()->status->getColor()">
                        {{ $this->getApp()->status->getLabel() }}
                    </x-filament::badge>
                    <x-filament::badge :color="$this->getApp()->is_enabled ? 'success' : 'gray'">
                        {{ $this->getApp()->is_enabled ? 'Enabled' : 'Disabled' }}
                    </x-filament::badge>
                    @php
                        $readinessState = $this->getReadinessState();
                        $readinessColor = match($readinessState) {
                            'ready' => 'success',
                            'setup_required' => 'warning',
                            'incomplete' => 'danger',
                            default => 'gray',
                        };
                        $readinessLabel = match($readinessState) {
                            'ready' => 'Ready',
                            'setup_required' => 'Setup Required',
                            'incomplete' => 'Incomplete',
                            default => 'Needs Attention',
                        };
                    @endphp
                    <x-filament::badge :color="$readinessColor">
                        {{ $readinessLabel }}
                    </x-filament::badge>
                </div>

                @if($this->getApp()->description)
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $this->getApp()->description }}</p>
                @endif

                <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-600 dark:text-gray-300">
                    <span>
                        <span class="font-medium">API Namespace:</span>
                        <code class="rounded bg-gray-100 px-1 py-0.5 text-xs dark:bg-gray-800">{{ $this->getApp()->api_namespace }}</code>
                    </span>
                    @if($this->getApp()->clientAccount)
                        <span>
                            <span class="font-medium">Client:</span>
                            {{ $this->getApp()->clientAccount->name }}
                        </span>
                    @endif
                    <span>
                        <span class="font-medium">Created:</span>
                        {{ $this->getApp()->created_at->format('M j, Y') }}
                    </span>
                </div>

                {{-- Base API URL --}}
                <div class="mt-1 flex items-center gap-2 rounded-lg border border-primary-200 bg-primary-50 px-3 py-2 dark:border-primary-800 dark:bg-primary-950">
                    <span class="text-xs font-semibold uppercase tracking-wide text-primary-600 dark:text-primary-400">Base URL</span>
                    <code class="font-mono text-sm font-semibold text-primary-800 dark:text-primary-200">
                        {{ $this->getBaseUrl() }}
                    </code>
                    <button
                        type="button"
                        x-data
                        x-on:click="
                            navigator.clipboard.writeText('{{ $this->getBaseUrl() }}');
                            $dispatch('filament-notification', { body: 'Base URL copied!', status: 'success' })
                        "
                        class="ml-auto rounded p-1 text-primary-500 hover:bg-primary-100 dark:hover:bg-primary-900"
                        title="Copy Base URL"
                    >
                        <x-heroicon-o-clipboard class="h-4 w-4" />
                    </button>
                </div>
            </div>

            {{-- Quick nav links --}}
            <div class="flex flex-wrap gap-2 sm:flex-col sm:items-end">
                <x-filament::link
                    :href="route('filament.admin.resources.studio-apps.edit', $this->record)"
                    color="gray"
                    size="sm"
                    icon="heroicon-o-pencil-square"
                >
                    Edit App
                </x-filament::link>
                <x-filament::link
                    :href="route('filament.admin.resources.api-request-logs.index')"
                    color="gray"
                    size="sm"
                    icon="heroicon-o-chart-bar"
                >
                    View API Logs
                </x-filament::link>
            </div>
        </div>
    </x-filament::section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         NEXT STEP RECOMMENDATION
    ═══════════════════════════════════════════════════════════════════════ --}}
    @php $nextStep = $this->getNextStep(); @endphp
    <x-filament::section>
        <div class="flex items-start gap-3">
            <div class="mt-0.5 shrink-0 rounded-full bg-info-50 p-2 text-info-600 dark:bg-info-950 dark:text-info-400">
                <x-heroicon-o-light-bulb class="h-5 w-5" />
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">What should I do next?</p>
                <p class="mt-0.5 text-sm text-gray-600 dark:text-gray-300">{{ $nextStep }}</p>
            </div>
        </div>
    </x-filament::section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         SMART QUICK ACTIONS (context-aware setup helpers)
    ═══════════════════════════════════════════════════════════════════════ --}}
    @php $quickActions = $this->getQuickActions(); @endphp
    @if(!empty($quickActions))
        <x-filament::section
            heading="Setup Actions"
            description="Complete these actions to finish configuring your API app."
            icon="heroicon-o-rocket-launch"
        >
            <div class="flex flex-col gap-3">
                @foreach($quickActions as $action)
                    <div class="flex items-center gap-3 rounded-lg border border-warning-200 bg-warning-50 px-4 py-3 dark:border-warning-800 dark:bg-warning-950">
                        <x-dynamic-component :component="$action['icon']" class="h-5 w-5 shrink-0 text-warning-600 dark:text-warning-400" />
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-warning-900 dark:text-warning-100">{{ $action['reason'] }}</p>
                        </div>
                        <x-filament::link
                            :href="$action['url']"
                            color="warning"
                            size="sm"
                        >
                            {{ $action['label'] }}
                        </x-filament::link>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         OVERVIEW CARDS
    ═══════════════════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @php
            $cards = [
                ['label' => 'Features', 'value' => $this->getEnabledFeaturesCount(), 'icon' => 'heroicon-o-puzzle-piece', 'color' => 'primary'],
                ['label' => 'API Keys', 'value' => $this->getApiKeysCount(), 'icon' => 'heroicon-o-key', 'color' => 'success'],
                ['label' => 'App Users', 'value' => $this->getActiveUsersCount(), 'icon' => 'heroicon-o-users', 'color' => 'info'],
                ['label' => 'Data Models', 'value' => $this->getDataModelsCount(), 'icon' => 'heroicon-o-table-cells', 'color' => 'warning'],
                ['label' => 'Settings', 'value' => $this->getSettingsCount(), 'icon' => 'heroicon-o-cog-6-tooth', 'color' => 'gray'],
                ['label' => 'Feature Flags', 'value' => $this->getFeatureFlagsCount(), 'icon' => 'heroicon-o-flag', 'color' => 'gray'],
                ['label' => 'Media Collections', 'value' => $this->getMediaCollectionsCount(), 'icon' => 'heroicon-o-photo', 'color' => 'gray'],
                ['label' => 'Device Types', 'value' => $this->getDeviceTypesCount(), 'icon' => 'heroicon-o-device-phone-mobile', 'color' => 'gray'],
                ['label' => 'Requests Today', 'value' => $this->getApiRequestsTodayCount(), 'icon' => 'heroicon-o-arrow-path', 'color' => 'success'],
                ['label' => 'Errors Today', 'value' => $this->getApiErrorsTodayCount(), 'icon' => 'heroicon-o-exclamation-triangle', 'color' => $this->getApiErrorsTodayCount() > 0 ? 'danger' : 'gray'],
            ];
        @endphp

        @foreach($cards as $card)
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="flex items-center gap-2">
                    <x-dynamic-component :component="$card['icon']" class="h-5 w-5 text-gray-400" />
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $card['label'] }}</span>
                </div>
                <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         API HEALTH DASHBOARD
    ═══════════════════════════════════════════════════════════════════════ --}}
    @php
        $healthState    = $this->getHealthState();
        $healthMetrics  = $this->getHealthMetrics();
        $healthBadge    = match($healthState) {
            'healthy'    => ['label' => 'Healthy',        'color' => 'success', 'icon' => 'heroicon-o-check-circle'],
            'warning'    => ['label' => 'Warning',        'color' => 'warning', 'icon' => 'heroicon-o-exclamation-triangle'],
            'critical'   => ['label' => 'Critical',       'color' => 'danger',  'icon' => 'heroicon-o-x-circle'],
            default      => ['label' => 'No Traffic Yet', 'color' => 'gray',    'icon' => 'heroicon-o-signal-slash'],
        };
        $breakdown      = $this->getStatusCodeBreakdown();
        $trend          = $this->getRequestTrend();
        $failingEps     = $this->getTopFailingEndpoints();
        $slowestEps     = $this->getSlowestEndpoints();
        $criticalErrors = $this->getRecentCriticalErrors();
        $healthRec      = $this->getHealthRecommendation();
    @endphp

    <x-filament::section
        heading="API Health"
        description="Monitor request volume, errors, and performance for this API App."
        icon="heroicon-o-heart"
        collapsible
    >
        <div class="flex flex-col gap-6">

            {{-- Health badge + time range selector --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <x-dynamic-component :component="$healthBadge['icon']" class="h-6 w-6 text-{{ $healthBadge['color'] }}-500" />
                    <div>
                        <x-filament::badge :color="$healthBadge['color']" size="lg">
                            {{ $healthBadge['label'] }}
                        </x-filament::badge>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            @if($healthState === 'no_traffic') No requests in selected time range.
                            @elseif($healthState === 'healthy') Error rate &lt; 5%, no 5xx errors, avg response &lt; 1000 ms.
                            @elseif($healthState === 'warning') Elevated errors or slow responses detected.
                            @else High error rate, 5xx errors, or very slow responses detected.
                            @endif
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Time range:</span>
                    <select
                        wire:model.live="healthTimeRange"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"
                    >
                        <option value="1h">Last 1 hour</option>
                        <option value="24h">Last 24 hours</option>
                        <option value="7d">Last 7 days</option>
                        <option value="30d">Last 30 days</option>
                    </select>
                </div>
            </div>

            {{-- Recommended action --}}
            @php
                $recColor = match($healthState) {
                    'critical'   => ['bg' => 'bg-danger-50 border-danger-200 dark:bg-danger-950 dark:border-danger-800', 'text' => 'text-danger-700 dark:text-danger-300', 'icon' => 'text-danger-500'],
                    'warning'    => ['bg' => 'bg-warning-50 border-warning-200 dark:bg-warning-950 dark:border-warning-800', 'text' => 'text-warning-700 dark:text-warning-300', 'icon' => 'text-warning-500'],
                    'no_traffic' => ['bg' => 'bg-gray-50 border-gray-200 dark:bg-gray-900 dark:border-gray-700', 'text' => 'text-gray-600 dark:text-gray-400', 'icon' => 'text-gray-400'],
                    default      => ['bg' => 'bg-success-50 border-success-200 dark:bg-success-950 dark:border-success-800', 'text' => 'text-success-700 dark:text-success-300', 'icon' => 'text-success-500'],
                };
            @endphp
            <div class="flex items-start gap-3 rounded-lg border px-4 py-3 {{ $recColor['bg'] }}">
                <x-heroicon-o-light-bulb class="mt-0.5 h-5 w-5 shrink-0 {{ $recColor['icon'] }}" />
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide {{ $recColor['text'] }}">Recommended Action</p>
                    <p class="mt-0.5 text-sm {{ $recColor['text'] }}">{{ $healthRec }}</p>
                </div>
            </div>

            {{-- Summary metric cards --}}
            @if($healthMetrics['total'] > 0)
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @php
                        $metricCards = [
                            ['label' => 'Total Requests',   'value' => number_format($healthMetrics['total']),     'icon' => 'heroicon-o-arrow-path',          'color' => 'text-gray-700 dark:text-gray-200'],
                            ['label' => 'Successful',        'value' => number_format($healthMetrics['successful']), 'icon' => 'heroicon-o-check-circle',        'color' => 'text-success-600 dark:text-success-400'],
                            ['label' => '4xx Client Errors', 'value' => number_format($healthMetrics['client_errors']), 'icon' => 'heroicon-o-exclamation-circle', 'color' => $healthMetrics['client_errors'] > 0 ? 'text-warning-600 dark:text-warning-400' : 'text-gray-400'],
                            ['label' => '5xx Server Errors', 'value' => number_format($healthMetrics['server_errors']), 'icon' => 'heroicon-o-x-circle',          'color' => $healthMetrics['server_errors'] > 0 ? 'text-danger-600 dark:text-danger-400' : 'text-gray-400'],
                            ['label' => 'Error Rate',        'value' => $healthMetrics['error_rate'].'%',           'icon' => 'heroicon-o-chart-bar',            'color' => $healthMetrics['error_rate'] >= 15 ? 'text-danger-600 dark:text-danger-400' : ($healthMetrics['error_rate'] >= 5 ? 'text-warning-600 dark:text-warning-400' : 'text-gray-700 dark:text-gray-200')],
                            ['label' => 'Avg Response',      'value' => $healthMetrics['avg_duration_ms'] !== null ? $healthMetrics['avg_duration_ms'].' ms' : '—', 'icon' => 'heroicon-o-clock', 'color' => ($healthMetrics['avg_duration_ms'] ?? 0) > 2500 ? 'text-danger-600 dark:text-danger-400' : (($healthMetrics['avg_duration_ms'] ?? 0) >= 1000 ? 'text-warning-600 dark:text-warning-400' : 'text-gray-700 dark:text-gray-200')],
                            ['label' => 'Slowest Response',  'value' => $healthMetrics['max_duration_ms'] !== null ? $healthMetrics['max_duration_ms'].' ms' : '—', 'icon' => 'heroicon-o-bolt-slash', 'color' => 'text-gray-700 dark:text-gray-200'],
                            ['label' => 'Last Request',      'value' => $healthMetrics['last_request_at'] ? \Carbon\Carbon::parse($healthMetrics['last_request_at'])->diffForHumans() : '—', 'icon' => 'heroicon-o-calendar', 'color' => 'text-gray-700 dark:text-gray-200'],
                        ];
                    @endphp
                    @foreach($metricCards as $card)
                        <div class="rounded-lg border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <div class="flex items-center gap-1.5">
                                <x-dynamic-component :component="$card['icon']" class="h-4 w-4 text-gray-400" />
                                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $card['label'] }}</span>
                            </div>
                            <p class="mt-1.5 text-xl font-bold {{ $card['color'] }}">{{ $card['value'] }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Status code breakdown --}}
            @if($healthMetrics['total'] > 0)
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Status Code Breakdown</p>
                    <div class="flex flex-col gap-2">
                        @foreach($breakdown as $family)
                            @if($family['count'] > 0 || $family['label'] !== 'Unknown')
                                <div class="flex items-center gap-3">
                                    <span class="w-36 shrink-0 text-xs text-gray-600 dark:text-gray-400">{{ $family['label'] }}</span>
                                    <div class="flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800" style="height:8px">
                                        <div
                                            class="h-full rounded-full @if($family['color'] === 'success') bg-success-500 @elseif($family['color'] === 'warning') bg-warning-500 @elseif($family['color'] === 'danger') bg-danger-500 @elseif($family['color'] === 'info') bg-info-500 @else bg-gray-400 @endif"
                                            style="width: {{ $family['percentage'] }}%"
                                        ></div>
                                    </div>
                                    <span class="w-16 text-right text-xs font-medium text-gray-700 dark:text-gray-300">
                                        {{ $family['count'] }} <span class="text-gray-400">({{ $family['percentage'] }}%)</span>
                                    </span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Request trend --}}
            @if(!empty($trend))
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        Request Trend
                        <span class="font-normal normal-case">
                            (grouped by {{ match($healthTimeRange) { '1h' => 'minute', '24h' => 'hour', default => 'day' } }})
                        </span>
                    </p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-700">
                                    <th class="pb-1.5 text-left font-semibold text-gray-600 dark:text-gray-400">Period</th>
                                    <th class="pb-1.5 text-right font-semibold text-gray-600 dark:text-gray-400">Requests</th>
                                    <th class="pb-1.5 text-right font-semibold text-gray-600 dark:text-gray-400">Errors</th>
                                    <th class="pb-1.5 text-right font-semibold text-gray-600 dark:text-gray-400">Error Rate</th>
                                    <th class="pb-1.5 pl-3 text-left font-semibold text-gray-600 dark:text-gray-400">Volume</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @php $maxTotal = max(array_column($trend, 'total')); @endphp
                                @foreach($trend as $bucket)
                                    @php
                                        $bucketErrRate = $bucket['total'] > 0 ? round(($bucket['errors'] / $bucket['total']) * 100) : 0;
                                        $barWidth = $maxTotal > 0 ? round(($bucket['total'] / $maxTotal) * 100) : 0;
                                    @endphp
                                    <tr>
                                        <td class="py-1 pr-3 font-mono text-gray-700 dark:text-gray-300">{{ $bucket['bucket'] }}</td>
                                        <td class="py-1 text-right text-gray-700 dark:text-gray-300">{{ $bucket['total'] }}</td>
                                        <td class="py-1 text-right {{ $bucket['errors'] > 0 ? 'text-danger-600 dark:text-danger-400' : 'text-gray-400' }}">{{ $bucket['errors'] }}</td>
                                        <td class="py-1 text-right {{ $bucketErrRate >= 15 ? 'text-danger-600 dark:text-danger-400' : ($bucketErrRate >= 5 ? 'text-warning-600 dark:text-warning-400' : 'text-gray-400') }}">
                                            {{ $bucketErrRate }}%
                                        </td>
                                        <td class="py-1 pl-3">
                                            <div class="h-2 w-32 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                                <div class="h-full rounded-full bg-primary-400" style="width:{{ $barWidth }}%"></div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- Top failing endpoints --}}
            <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Top Failing Endpoints</p>
                @if(!empty($failingEps))
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-700">
                                    <th class="pb-1.5 text-left font-semibold text-gray-600 dark:text-gray-400">Method</th>
                                    <th class="pb-1.5 text-left font-semibold text-gray-600 dark:text-gray-400">Path</th>
                                    <th class="pb-1.5 text-right font-semibold text-gray-600 dark:text-gray-400">Errors</th>
                                    <th class="pb-1.5 text-right font-semibold text-gray-600 dark:text-gray-400">Last Status</th>
                                    <th class="pb-1.5 text-right font-semibold text-gray-600 dark:text-gray-400">Last Error</th>
                                    <th class="pb-1.5 text-right font-semibold text-gray-600 dark:text-gray-400"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($failingEps as $ep)
                                    @php
                                        $methodColor = match($ep['method']) {
                                            'GET'    => 'bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-300',
                                            'POST'   => 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300',
                                            'PATCH', 'PUT' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-300',
                                            'DELETE' => 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300',
                                            default  => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                                        };
                                        $statusColor = $ep['last_status_code'] >= 500 ? 'text-danger-600 dark:text-danger-400' : 'text-warning-600 dark:text-warning-400';
                                    @endphp
                                    <tr>
                                        <td class="py-1.5 pr-2">
                                            <span class="inline-flex items-center rounded px-1.5 py-0.5 font-mono font-bold {{ $methodColor }}">{{ $ep['method'] }}</span>
                                        </td>
                                        <td class="py-1.5 pr-3 font-mono text-gray-700 dark:text-gray-300">{{ $ep['path'] }}</td>
                                        <td class="py-1.5 text-right font-semibold text-danger-600 dark:text-danger-400">{{ $ep['error_count'] }}</td>
                                        <td class="py-1.5 text-right font-mono {{ $statusColor }}">{{ $ep['last_status_code'] }}</td>
                                        <td class="py-1.5 text-right text-gray-400">
                                            {{ $ep['last_error_at'] ? \Carbon\Carbon::parse($ep['last_error_at'])->diffForHumans() : '—' }}
                                        </td>
                                        <td class="py-1.5 text-right">
                                            @if($ep['last_log_id'])
                                                <a href="{{ route('filament.admin.resources.api-request-logs.view', ['record' => $ep['last_log_id']]) }}" class="text-primary-600 hover:underline dark:text-primary-400">Log →</a>
                                            @endif
                                        </td>
                                    </tr>
                                    @if($ep['last_error_message'])
                                        <tr class="border-none">
                                            <td colspan="6" class="pb-1.5 pt-0 pl-0 text-gray-400 italic">{{ $ep['last_error_message'] }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-gray-400 dark:text-gray-500">No failing endpoints in this time range.</p>
                @endif
            </div>

            {{-- Slowest endpoints --}}
            <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Slowest Endpoints</p>
                @if(!empty($slowestEps))
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-700">
                                    <th class="pb-1.5 text-left font-semibold text-gray-600 dark:text-gray-400">Method</th>
                                    <th class="pb-1.5 text-left font-semibold text-gray-600 dark:text-gray-400">Path</th>
                                    <th class="pb-1.5 text-right font-semibold text-gray-600 dark:text-gray-400">Avg (ms)</th>
                                    <th class="pb-1.5 text-right font-semibold text-gray-600 dark:text-gray-400">Max (ms)</th>
                                    <th class="pb-1.5 text-right font-semibold text-gray-600 dark:text-gray-400">Requests</th>
                                    <th class="pb-1.5 text-right font-semibold text-gray-600 dark:text-gray-400"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($slowestEps as $ep)
                                    @php
                                        $methodColor = match($ep['method']) {
                                            'GET'    => 'bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-300',
                                            'POST'   => 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300',
                                            'PATCH', 'PUT' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-300',
                                            'DELETE' => 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300',
                                            default  => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                                        };
                                        $avgColor = $ep['avg_duration_ms'] > 2500 ? 'text-danger-600 dark:text-danger-400' : ($ep['avg_duration_ms'] >= 1000 ? 'text-warning-600 dark:text-warning-400' : 'text-gray-700 dark:text-gray-300');
                                    @endphp
                                    <tr>
                                        <td class="py-1.5 pr-2">
                                            <span class="inline-flex items-center rounded px-1.5 py-0.5 font-mono font-bold {{ $methodColor }}">{{ $ep['method'] }}</span>
                                        </td>
                                        <td class="py-1.5 pr-3 font-mono text-gray-700 dark:text-gray-300">{{ $ep['path'] }}</td>
                                        <td class="py-1.5 text-right font-semibold {{ $avgColor }}">{{ number_format($ep['avg_duration_ms']) }}</td>
                                        <td class="py-1.5 text-right text-gray-500 dark:text-gray-400">{{ number_format($ep['max_duration_ms']) }}</td>
                                        <td class="py-1.5 text-right text-gray-500 dark:text-gray-400">{{ $ep['request_count'] }}</td>
                                        <td class="py-1.5 text-right">
                                            @if($ep['last_log_id'])
                                                <a href="{{ route('filament.admin.resources.api-request-logs.view', ['record' => $ep['last_log_id']]) }}" class="text-primary-600 hover:underline dark:text-primary-400">Log →</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-gray-400 dark:text-gray-500">No endpoint duration data in this time range.</p>
                @endif
            </div>

            {{-- Recent critical errors --}}
            <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Recent Critical Errors</p>
                @if($criticalErrors->isNotEmpty())
                    <div class="flex flex-col divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($criticalErrors as $log)
                            @php
                                $statusColor = $log->status_code >= 500 ? 'text-danger-600 dark:text-danger-400' : 'text-warning-600 dark:text-warning-400';
                            @endphp
                            <div class="flex flex-wrap items-start gap-2 py-2 text-xs">
                                <span class="shrink-0 text-gray-400">{{ $log->created_at->diffForHumans() }}</span>
                                <span class="font-mono font-bold text-gray-500 dark:text-gray-400">{{ $log->method }}</span>
                                <span class="flex-1 truncate font-mono text-gray-700 dark:text-gray-300">{{ $log->path }}</span>
                                <span class="font-mono font-bold {{ $statusColor }}">{{ $log->status_code }}</span>
                                @if($log->duration_ms)
                                    <span class="text-gray-400">{{ $log->duration_ms }}ms</span>
                                @endif
                                <a
                                    href="{{ route('filament.admin.resources.api-request-logs.view', ['record' => $log->id]) }}"
                                    class="text-primary-600 hover:underline dark:text-primary-400"
                                >
                                    View →
                                </a>
                                @if($log->error_message)
                                    <p class="w-full text-gray-400 italic">{{ \Illuminate\Support\Str::limit($log->error_message, 120) }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="flex items-center gap-2 rounded-lg border border-success-200 bg-success-50 px-3 py-2 dark:border-success-800 dark:bg-success-950">
                        <x-heroicon-o-check-circle class="h-4 w-4 text-success-500" />
                        <p class="text-sm text-success-700 dark:text-success-300">No critical errors in this time range.</p>
                    </div>
                @endif
            </div>

            {{-- Visitor Management health guidance --}}
            @if($this->showVisitorManagementGuide())
                <div class="rounded-lg border border-info-200 bg-info-50 p-4 dark:border-info-800 dark:bg-info-950">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-info-700 dark:text-info-300">Visitor Management Health Tips</p>
                    <ul class="flex flex-col gap-1">
                        @foreach($this->getVisitorManagementHealthGuidance() as $tip)
                            <li class="flex items-start gap-2 text-xs text-info-700 dark:text-info-300">
                                <x-heroicon-o-information-circle class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                                {{ $tip }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

        </div>
    </x-filament::section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         READINESS CHECKLIST
    ═══════════════════════════════════════════════════════════════════════ --}}
    <x-filament::section
        heading="Readiness Checklist"
        description="Complete these steps to get your API App ready for use."
        collapsible
    >
        <div class="flex flex-col divide-y divide-gray-100 dark:divide-gray-800">
            @foreach($this->getReadinessChecklist() as $item)
                @php
                    $statusIcon = match($item['status']) {
                        'complete' => 'heroicon-o-check-circle',
                        'needs_setup' => 'heroicon-o-exclamation-circle',
                        default => 'heroicon-o-minus-circle',
                    };
                    $statusColor = match($item['status']) {
                        'complete' => 'text-success-500',
                        'needs_setup' => 'text-warning-500',
                        default => 'text-gray-300 dark:text-gray-600',
                    };
                @endphp
                <div class="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                    <x-dynamic-component :component="$statusIcon" class="mt-0.5 h-5 w-5 shrink-0 {{ $statusColor }}" />
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $item['label'] }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $item['detail'] }}</p>
                    </div>
                    <div class="ml-auto">
                        @if($item['status'] === 'complete')
                            <x-filament::badge color="success" size="sm">Done</x-filament::badge>
                        @elseif($item['status'] === 'needs_setup')
                            <x-filament::badge color="warning" size="sm">Setup needed</x-filament::badge>
                        @else
                            <x-filament::badge color="gray" size="sm">Optional</x-filament::badge>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         API ENDPOINTS WITH cURL EXAMPLES
    ═══════════════════════════════════════════════════════════════════════ --}}
    <x-filament::section
        heading="API Endpoints"
        description="Generated endpoints with copyable cURL examples. Click any endpoint to expand its usage."
        collapsible
    >
        @php $endpointGroups = $this->getEndpointGroups(); @endphp

        @foreach($endpointGroups as $group)
            <div class="mb-8 last:mb-0">
                <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    {{ $group['group'] }}
                </h3>
                <div class="flex flex-col gap-2">
                    @foreach($group['endpoints'] as $ep)
                        @php
                            $methodColor = match($ep['method']) {
                                'GET' => 'bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-300',
                                'POST' => 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300',
                                'PATCH', 'PUT' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-300',
                                'DELETE' => 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300',
                                default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                            };
                            $curlId = 'curl-'.md5($ep['method'].$ep['path']);
                        @endphp

                        <div
                            x-data="{ open: false }"
                            class="rounded-lg border border-gray-100 dark:border-gray-800"
                        >
                            {{-- Endpoint row --}}
                            <div
                                class="flex flex-wrap items-center gap-2 px-3 py-2 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-800/50 rounded-t-lg"
                                x-on:click="open = !open"
                            >
                                <span class="inline-flex items-center rounded px-2 py-0.5 font-mono text-xs font-bold {{ $methodColor }}">
                                    {{ $ep['method'] }}
                                </span>
                                <code class="flex-1 font-mono text-sm text-gray-800 dark:text-gray-200">{{ $ep['path'] }}</code>

                                @if($ep['auth'])
                                    <span class="rounded bg-orange-50 px-1.5 py-0.5 text-xs text-orange-600 dark:bg-orange-950 dark:text-orange-400" title="Requires authentication">
                                        Auth required
                                    </span>
                                @else
                                    <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-xs text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400">
                                        Public
                                    </span>
                                @endif

                                <button
                                    type="button"
                                    x-on:click.stop="navigator.clipboard.writeText('{{ $ep['path'] }}'); $dispatch('filament-notification', { body: 'Endpoint path copied!', status: 'success' })"
                                    class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-300"
                                    title="Copy path"
                                >
                                    <x-heroicon-o-clipboard class="h-3.5 w-3.5" />
                                </button>

                                <x-heroicon-o-chevron-down class="h-4 w-4 text-gray-400 transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
                            </div>

                            {{-- Expandable cURL + body example --}}
                            <div
                                x-show="open"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 -translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                class="border-t border-gray-100 dark:border-gray-800 px-3 pb-3 pt-2 bg-gray-50 dark:bg-gray-900/50 rounded-b-lg"
                            >
                                <p class="mb-1.5 text-xs text-gray-500 dark:text-gray-400">{{ $ep['description'] }}</p>

                                {{-- cURL example --}}
                                <div class="mb-2">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">cURL Example</span>
                                        <button
                                            type="button"
                                            x-data
                                            x-on:click="navigator.clipboard.writeText({{ json_encode($ep['curl']) }}); $dispatch('filament-notification', { body: 'cURL copied!', status: 'success' })"
                                            class="flex items-center gap-1 rounded px-2 py-0.5 text-xs text-primary-600 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-950"
                                        >
                                            <x-heroicon-o-clipboard class="h-3 w-3" />
                                            Copy
                                        </button>
                                    </div>
                                    <pre class="overflow-x-auto rounded bg-gray-900 p-3 text-xs text-green-300 dark:bg-gray-950"><code>{{ $ep['curl'] }}</code></pre>
                                </div>

                                {{-- Request body example (POST/PATCH only) --}}
                                @if(!empty($ep['body']))
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Request Body Example</span>
                                            <button
                                                type="button"
                                                x-data
                                                x-on:click="navigator.clipboard.writeText({{ json_encode($ep['body']) }}); $dispatch('filament-notification', { body: 'Request body copied!', status: 'success' })"
                                                class="flex items-center gap-1 rounded px-2 py-0.5 text-xs text-primary-600 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-950"
                                            >
                                                <x-heroicon-o-clipboard class="h-3 w-3" />
                                                Copy
                                            </button>
                                        </div>
                                        <pre class="overflow-x-auto rounded bg-gray-900 p-3 text-xs text-yellow-300 dark:bg-gray-950"><code>{{ $ep['body'] }}</code></pre>
                                    </div>
                                @endif

                                @if(!empty($ep['is_multipart']))
                                    <p class="mt-1.5 text-xs text-gray-400 dark:text-gray-500">
                                        Use <code class="text-xs">multipart/form-data</code>. Replace <code class="text-xs">/path/to/file.pdf</code> with your actual file path.
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        @if(empty($endpointGroups))
            <p class="text-sm text-gray-400">No endpoints yet. Enable a Feature to generate API endpoints.</p>
        @endif
    </x-filament::section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         API TEST CONSOLE
    ═══════════════════════════════════════════════════════════════════════ --}}
    <x-filament::section
        heading="API Test Console"
        description="Send a safe test request to this API App and inspect the response without leaving the workspace."
        collapsible
        icon="heroicon-o-beaker"
    >
        @php
            $testableEndpoints = $this->getTestableEndpoints();
            $testEndpointGroups = [];
            foreach ($testableEndpoints as $ep) {
                $testEndpointGroups[$ep['group']][] = $ep;
            }
            $selectedEp = $this->getSelectedEndpoint();
        @endphp

        <div class="flex flex-col gap-5">

            {{-- Step 1: Select endpoint --}}
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-gray-700 dark:text-gray-300">
                    1. Select Endpoint
                </label>
                <select
                    wire:model.live="selectedEndpointKey"
                    class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"
                >
                    <option value="">— Select an endpoint to test —</option>
                    @foreach($testEndpointGroups as $groupName => $groupEndpoints)
                        <optgroup label="{{ $groupName }}">
                            @foreach($groupEndpoints as $ep)
                                <option value="{{ $ep['key'] }}">
                                    {{ $ep['label'] }}{{ !$ep['testable'] ? ' (cURL only)' : '' }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            @if($selectedEp)

                {{-- Endpoint info bar --}}
                <div class="flex flex-wrap items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 dark:border-gray-700 dark:bg-gray-900">
                    @php
                        $methodColor = match($selectedEp['method']) {
                            'GET'    => 'bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-300',
                            'POST'   => 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300',
                            'PATCH', 'PUT' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-300',
                            'DELETE' => 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300',
                            default  => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                        };
                    @endphp
                    <span class="inline-flex items-center rounded px-2 py-0.5 font-mono text-xs font-bold {{ $methodColor }}">
                        {{ $selectedEp['method'] }}
                    </span>
                    <code class="flex-1 font-mono text-sm text-gray-800 dark:text-gray-200">{{ $selectedEp['path'] }}</code>
                    @if($selectedEp['auth'])
                        <span class="rounded bg-orange-50 px-2 py-0.5 text-xs text-orange-600 dark:bg-orange-950 dark:text-orange-400">Auth required</span>
                    @else
                        <span class="rounded bg-emerald-50 px-2 py-0.5 text-xs text-emerald-600 dark:bg-emerald-950 dark:text-emerald-400">Public</span>
                    @endif
                    @if($selectedEp['destructive'])
                        <span class="rounded bg-red-50 px-2 py-0.5 text-xs font-medium text-red-600 dark:bg-red-950 dark:text-red-400">Destructive</span>
                    @endif
                    <p class="w-full text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $selectedEp['description'] }}</p>
                </div>

                @if(!$selectedEp['testable'])
                    {{-- Non-testable: show reason --}}
                    <div class="flex items-start gap-3 rounded-lg border border-warning-200 bg-warning-50 px-4 py-3 dark:border-warning-800 dark:bg-warning-950">
                        <x-heroicon-o-information-circle class="mt-0.5 h-5 w-5 shrink-0 text-warning-600 dark:text-warning-400" />
                        <p class="text-sm text-warning-700 dark:text-warning-300">{{ $selectedEp['disabled_reason'] }}</p>
                    </div>
                @else

                    {{-- Step 2: Auth token (if required) --}}
                    @if($selectedEp['auth'])
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-gray-700 dark:text-gray-300">
                                2. Bearer Token
                                <span class="ml-1 font-normal text-gray-500">(required)</span>
                            </label>
                            <input
                                type="text"
                                wire:model="testBearerToken"
                                placeholder="Paste your Bearer token here"
                                autocomplete="off"
                                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 font-mono text-sm shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"
                            >
                            <p class="mt-1 text-xs text-gray-400">Token is not stored. It is only used for this request.</p>

                            @if($selectedEp['key'] === 'auth.logout')
                                <div class="mt-2 flex items-start gap-2 rounded-lg border border-warning-200 bg-warning-50 px-3 py-2 dark:border-warning-800 dark:bg-warning-950">
                                    <x-heroicon-o-exclamation-triangle class="mt-0.5 h-4 w-4 shrink-0 text-warning-600 dark:text-warning-400" />
                                    <p class="text-xs text-warning-700 dark:text-warning-300">
                                        <strong>Warning:</strong> Logout will permanently revoke the token you enter. Only use a token you are willing to invalidate.
                                    </p>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Step 3: Request body (POST/PATCH/PUT) --}}
                    @if(in_array($selectedEp['method'], ['POST', 'PATCH', 'PUT']))
                        <div>
                            <div class="mb-1.5 flex items-center justify-between">
                                <label class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                                    {{ $selectedEp['auth'] ? '3.' : '2.' }} Request Body
                                    <span class="ml-1 font-normal text-gray-500">(JSON)</span>
                                </label>
                                @if($this->testRequestBody)
                                    <button
                                        type="button"
                                        x-data
                                        x-on:click="navigator.clipboard.writeText({{ json_encode($this->testRequestBody) }}); $dispatch('filament-notification', { body: 'Request body copied!', status: 'success' })"
                                        class="flex items-center gap-1 rounded px-2 py-0.5 text-xs text-primary-600 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-950"
                                    >
                                        <x-heroicon-o-clipboard class="h-3 w-3" />
                                        Copy
                                    </button>
                                @endif
                            </div>
                            <textarea
                                wire:model="testRequestBody"
                                rows="7"
                                spellcheck="false"
                                placeholder='{ "key": "value" }'
                                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 font-mono text-xs shadow-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"
                            ></textarea>
                            <p class="mt-1 text-xs text-gray-400">Must be valid JSON. The body above is pre-filled from your API configuration.</p>
                        </div>
                    @endif

                    {{-- Destructive confirmation --}}
                    @if($selectedEp['destructive'])
                        <div class="flex items-start gap-3 rounded-lg border border-danger-200 bg-danger-50 px-4 py-3 dark:border-danger-800 dark:bg-danger-950">
                            <div class="flex items-center gap-2 mt-0.5">
                                <input
                                    type="checkbox"
                                    wire:model="confirmDestructive"
                                    id="confirm-destructive"
                                    class="h-4 w-4 rounded border-gray-300 text-danger-600 focus:ring-danger-500"
                                >
                            </div>
                            <label for="confirm-destructive" class="cursor-pointer text-sm text-danger-700 dark:text-danger-300">
                                <strong>I understand</strong> — this action may modify or permanently delete data. Confirm to proceed.
                            </label>
                        </div>
                    @endif

                    {{-- Send button --}}
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            wire:click="sendTestRequest"
                            wire:loading.attr="disabled"
                            wire:loading.class="opacity-60 cursor-not-allowed"
                            class="inline-flex items-center gap-2 rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 disabled:opacity-60 dark:bg-primary-500 dark:hover:bg-primary-600"
                        >
                            <x-heroicon-o-paper-airplane class="h-4 w-4" wire:loading.remove wire:target="sendTestRequest" />
                            <x-heroicon-o-arrow-path class="h-4 w-4 animate-spin" wire:loading wire:target="sendTestRequest" />
                            <span wire:loading.remove wire:target="sendTestRequest">Send Request</span>
                            <span wire:loading wire:target="sendTestRequest">Sending…</span>
                        </button>
                        @if($this->testWasSent || $this->testError)
                            <span class="text-xs text-gray-400">Last sent at {{ $this->testResponseTimestamp ?? '—' }}</span>
                        @endif
                    </div>

                @endif {{-- end testable --}}

                {{-- Error message --}}
                @if($this->testError)
                    <div class="flex items-start gap-3 rounded-lg border border-danger-200 bg-danger-50 px-4 py-3 dark:border-danger-800 dark:bg-danger-950">
                        <x-heroicon-o-exclamation-circle class="mt-0.5 h-5 w-5 shrink-0 text-danger-600 dark:text-danger-400" />
                        <p class="text-sm text-danger-700 dark:text-danger-300">{{ $this->testError }}</p>
                    </div>
                @endif

                {{-- Response panel --}}
                @if($this->testWasSent && !$this->testError)
                    @php
                        $statusCode = $this->testResponseStatus ?? 0;
                        $isSuccess  = $statusCode >= 200 && $statusCode < 300;
                        $isClientError = $statusCode >= 400 && $statusCode < 500;
                        $isServerError = $statusCode >= 500;
                        $statusBadgeColor = $isSuccess ? 'success' : ($isServerError ? 'danger' : 'warning');
                    @endphp
                    <div class="rounded-lg border border-gray-200 dark:border-gray-700">
                        {{-- Response header bar --}}
                        <div class="flex flex-wrap items-center gap-3 border-b border-gray-200 bg-gray-50 px-4 py-2.5 dark:border-gray-700 dark:bg-gray-900">
                            <span class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Response</span>
                            <x-filament::badge :color="$statusBadgeColor" size="sm">
                                {{ $statusCode }}
                                @if($isSuccess) ✓ Success @elseif($isClientError) Client Error @else Server Error @endif
                            </x-filament::badge>
                            @if($this->testResponseDurationMs !== null)
                                <span class="rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                    {{ $this->testResponseDurationMs }} ms
                                </span>
                            @endif
                            @if($this->testResponseTimestamp)
                                <span class="ml-auto text-xs text-gray-400">{{ $this->testResponseTimestamp }}</span>
                            @endif
                        </div>

                        {{-- Response body --}}
                        <div class="relative">
                            @if($this->testResponseBody)
                                <div class="absolute right-2 top-2 z-10">
                                    <button
                                        type="button"
                                        x-data
                                        x-on:click="navigator.clipboard.writeText({{ json_encode($this->testResponseBody) }}); $dispatch('filament-notification', { body: 'Response copied!', status: 'success' })"
                                        class="flex items-center gap-1 rounded px-2 py-0.5 text-xs text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-300"
                                    >
                                        <x-heroicon-o-clipboard class="h-3 w-3" />
                                        Copy
                                    </button>
                                </div>
                            @endif
                            <pre class="max-h-80 overflow-auto rounded-b-lg bg-gray-900 p-4 text-xs text-green-300 dark:bg-gray-950"><code>{{ $this->testResponseBody ?: '(empty response body)' }}</code></pre>
                        </div>

                        {{-- Matching API log --}}
                        <div class="border-t border-gray-200 px-4 py-2.5 dark:border-gray-700">
                            @if($this->testMatchingLogId)
                                <div class="flex items-center gap-2">
                                    <x-heroicon-o-document-magnifying-glass class="h-4 w-4 text-primary-500" />
                                    <span class="text-xs text-gray-600 dark:text-gray-400">API log recorded:</span>
                                    <x-filament::badge :color="$isSuccess ? 'success' : 'warning'" size="sm">
                                        {{ $this->testMatchingLogStatusCode }}
                                    </x-filament::badge>
                                    @if($this->testMatchingLogDurationMs !== null)
                                        <span class="text-xs text-gray-400">{{ $this->testMatchingLogDurationMs }} ms</span>
                                    @endif
                                    <a
                                        href="{{ route('filament.admin.resources.api-request-logs.view', ['record' => $this->testMatchingLogId]) }}"
                                        class="ml-auto text-xs text-primary-600 hover:underline dark:text-primary-400"
                                    >
                                        View in API Logs →
                                    </a>
                                </div>
                            @else
                                <p class="text-xs text-gray-400">No matching API log found yet. Make sure the Observability module is enabled to record requests.</p>
                            @endif
                        </div>
                    </div>
                @endif

            @else
                <div class="flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 dark:border-gray-700 dark:bg-gray-900">
                    <x-heroicon-o-cursor-arrow-rays class="h-5 w-5 text-gray-400" />
                    <p class="text-sm text-gray-500 dark:text-gray-400">Select an endpoint above to configure and send a test request.</p>
                </div>
            @endif

        </div>
    </x-filament::section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         API DOCUMENTATION (structured, readable)
    ═══════════════════════════════════════════════════════════════════════ --}}
    <x-filament::section
        heading="API Documentation"
        description="Auto-generated docs based on your configuration. Use the Download button (top right) to export as Markdown."
        collapsible
        collapsed
    >
        @php $docSections = $this->getApiDocSections(); @endphp

        {{-- Copy Markdown button --}}
        @php $fullMarkdown = $this->generateMarkdownDocs(); @endphp
        <div class="mb-4 flex justify-end">
            <button
                type="button"
                x-data
                x-on:click="navigator.clipboard.writeText({{ json_encode($fullMarkdown) }}); $dispatch('filament-notification', { body: 'API docs copied as Markdown!', status: 'success' })"
                class="flex items-center gap-1.5 rounded-lg border border-primary-200 bg-primary-50 px-3 py-1.5 text-sm text-primary-700 hover:bg-primary-100 dark:border-primary-800 dark:bg-primary-950 dark:text-primary-300 dark:hover:bg-primary-900"
            >
                <x-heroicon-o-clipboard-document-list class="h-4 w-4" />
                Copy Markdown Docs
            </button>
        </div>

        {{-- Section navigation --}}
        <div class="mb-6 flex flex-wrap gap-2">
            @foreach($docSections as $i => $section)
                <a
                    href="#doc-section-{{ $i }}"
                    class="rounded-full border border-gray-200 bg-gray-50 px-3 py-1 text-xs text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700"
                >
                    {{ $section['title'] }}
                </a>
            @endforeach
        </div>

        <div class="flex flex-col gap-6">
            @foreach($docSections as $i => $section)
                <div id="doc-section-{{ $i }}">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ $section['title'] }}</h3>
                        <button
                            type="button"
                            x-data
                            x-on:click="navigator.clipboard.writeText({{ json_encode("## {$section['title']}\n\n{$section['content']}") }}); $dispatch('filament-notification', { body: 'Section copied!', status: 'success' })"
                            class="flex items-center gap-1 rounded px-2 py-0.5 text-xs text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-300"
                        >
                            <x-heroicon-o-clipboard class="h-3 w-3" />
                            Copy
                        </button>
                    </div>
                    <div class="rounded-lg border border-gray-100 bg-gray-50 p-4 text-sm dark:border-gray-800 dark:bg-gray-900">
                        <div class="prose prose-sm dark:prose-invert max-w-none whitespace-pre-wrap font-mono text-xs text-gray-700 dark:text-gray-300">{{ $section['content'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         VISITOR MANAGEMENT SETUP GUIDE
    ═══════════════════════════════════════════════════════════════════════ --}}
    @if($this->showVisitorManagementGuide())
        @php $vmGuide = $this->getVisitorManagementGuide(); @endphp
        <x-filament::section
            heading="Build a Visitor Management API"
            description="Recommended setup for a Visitor Management SaaS application using API Studio."
            collapsible
            collapsed
            icon="heroicon-o-building-office"
        >
            <div class="flex flex-col gap-6">

                {{-- Recommended features --}}
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Recommended Features</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($vmGuide['features'] as $feature)
                            <x-filament::badge color="primary">{{ $feature }}</x-filament::badge>
                        @endforeach
                    </div>
                </div>

                {{-- Suggested settings --}}
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Suggested Settings</p>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-700">
                                    <th class="pb-2 text-left font-semibold text-gray-600 dark:text-gray-400">Key</th>
                                    <th class="pb-2 text-left font-semibold text-gray-600 dark:text-gray-400">Example Value</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @foreach($vmGuide['settings'] as $setting)
                                    <tr>
                                        <td class="py-1.5 pr-4 font-mono text-gray-800 dark:text-gray-200"><code>{{ $setting['key'] }}</code></td>
                                        <td class="py-1.5 text-gray-500 dark:text-gray-400">{{ $setting['example'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Suggested feature flags --}}
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Suggested Feature Flags</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($vmGuide['feature_flags'] as $flag)
                            <code class="rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $flag }}</code>
                        @endforeach
                    </div>
                </div>

                {{-- Data models --}}
                <div>
                    <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Suggested Data Models & Example Requests</p>
                    <div class="flex flex-col gap-4">
                        @foreach($vmGuide['data_models'] as $model)
                            <div class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
                                <div class="mb-2 flex items-center gap-2">
                                    <code class="rounded bg-primary-50 px-2 py-0.5 text-sm font-bold text-primary-700 dark:bg-primary-950 dark:text-primary-300">{{ $model['name'] }}</code>
                                    <span class="text-xs text-gray-500">→ <code class="text-xs text-gray-600 dark:text-gray-400">{{ $model['endpoint'] }}</code></span>
                                </div>
                                <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">
                                    <span class="font-medium">Fields:</span> {{ $model['fields'] }}
                                </p>
                                <div>
                                    <div class="mb-1 flex items-center justify-between">
                                        <span class="text-xs font-semibold uppercase tracking-wide text-gray-400">Example POST body</span>
                                        <button
                                            type="button"
                                            x-data
                                            x-on:click="navigator.clipboard.writeText({{ json_encode($model['example_payload']) }}); $dispatch('filament-notification', { body: 'Example payload copied!', status: 'success' })"
                                            class="flex items-center gap-1 rounded px-2 py-0.5 text-xs text-primary-600 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-950"
                                        >
                                            <x-heroicon-o-clipboard class="h-3 w-3" />
                                            Copy
                                        </button>
                                    </div>
                                    <pre class="overflow-x-auto rounded bg-gray-900 p-3 text-xs text-yellow-300 dark:bg-gray-950"><code>{{ $model['example_payload'] }}</code></pre>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-lg border border-info-200 bg-info-50 p-3 text-sm text-info-700 dark:border-info-800 dark:bg-info-950 dark:text-info-300">
                    To create these Data Models, go to <strong>Dynamic Entities</strong> and create each one with the fields listed above. The endpoints will be generated automatically.
                </div>
            </div>
        </x-filament::section>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         API HEALTH ALERTS
    ═══════════════════════════════════════════════════════════════════════ --}}
    @php
        $openAlerts = $this->getOpenAlerts();
        $openCount = $this->getOpenAlertsCount();
        $criticalCount = $this->getOpenCriticalAlertsCount();
        $warningCount = $this->getOpenWarningAlertsCount();
        $latestAlert = $this->getLatestOpenAlert();
        $thresholds = $this->getThresholdSummary();
        $alertsEnabled = $this->getAlertsEnabled();
    @endphp
    <x-filament::section
        heading="API Health Alerts"
        description="Open alerts for this API App based on health threshold evaluation."
        collapsible
        :collapsed="$openCount === 0"
    >
        {{-- Alert status banner --}}
        @if(! $alertsEnabled)
            <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-bell-slash class="h-4 w-4" />
                    <span>Health alerts are <strong>disabled</strong> for this app. Set the <code>health_alerts_enabled</code> app setting to <code>true</code> to enable them.</span>
                </div>
            </div>
        @elseif($openCount === 0)
            <div class="mb-4 rounded-lg border border-success-200 bg-success-50 p-3 text-sm text-success-700 dark:border-success-800 dark:bg-success-950 dark:text-success-300">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-check-circle class="h-4 w-4" />
                    <span>No open health alerts for this API App.</span>
                </div>
            </div>
        @else
            <div class="mb-4 flex flex-wrap items-center gap-3">
                @if($criticalCount > 0)
                    <div class="flex items-center gap-1.5 rounded-lg border border-danger-300 bg-danger-50 px-3 py-1.5 dark:border-danger-700 dark:bg-danger-950">
                        <x-heroicon-o-exclamation-circle class="h-4 w-4 text-danger-600 dark:text-danger-400" />
                        <span class="text-sm font-semibold text-danger-700 dark:text-danger-300">{{ $criticalCount }} Critical</span>
                    </div>
                @endif
                @if($warningCount > 0)
                    <div class="flex items-center gap-1.5 rounded-lg border border-warning-300 bg-warning-50 px-3 py-1.5 dark:border-warning-700 dark:bg-warning-950">
                        <x-heroicon-o-exclamation-triangle class="h-4 w-4 text-warning-600 dark:text-warning-400" />
                        <span class="text-sm font-semibold text-warning-700 dark:text-warning-300">{{ $warningCount }} Warning</span>
                    </div>
                @endif
                <x-filament::link
                    :href="$this->getHealthAlertsResourceUrl()"
                    color="gray"
                    size="sm"
                    icon="heroicon-o-arrow-top-right-on-square"
                    class="ml-auto"
                >
                    View All Health Alerts
                </x-filament::link>
            </div>
        @endif

        {{-- Latest open alert --}}
        @if($latestAlert !== null)
            <div class="mb-4 rounded-lg border {{ $latestAlert->isCritical() ? 'border-danger-300 bg-danger-50 dark:border-danger-700 dark:bg-danger-950' : 'border-warning-300 bg-warning-50 dark:border-warning-700 dark:bg-warning-950' }} p-4">
                <div class="mb-2 flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide {{ $latestAlert->isCritical() ? 'text-danger-600 dark:text-danger-400' : 'text-warning-600 dark:text-warning-400' }}">
                            Latest Open Alert — {{ ucfirst($latestAlert->level) }}
                        </p>
                        <p class="mt-1 font-semibold {{ $latestAlert->isCritical() ? 'text-danger-800 dark:text-danger-200' : 'text-warning-800 dark:text-warning-200' }}">
                            {{ $latestAlert->title }}
                        </p>
                        @if($latestAlert->message)
                            <p class="mt-1 text-sm {{ $latestAlert->isCritical() ? 'text-danger-700 dark:text-danger-300' : 'text-warning-700 dark:text-warning-300' }}">
                                {{ $latestAlert->message }}
                            </p>
                        @endif
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Triggered {{ $latestAlert->triggered_at->diffForHumans() }}
                            · {{ ucwords(str_replace('_', ' ', $latestAlert->type)) }}
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 mt-2">
                    @if($latestAlert->isOpen())
                        <button
                            wire:click="acknowledgeAlert({{ $latestAlert->id }})"
                            wire:confirm="Acknowledge this alert?"
                            class="rounded-md border border-warning-400 bg-warning-100 px-3 py-1 text-xs font-semibold text-warning-800 hover:bg-warning-200 dark:border-warning-600 dark:bg-warning-900 dark:text-warning-200 dark:hover:bg-warning-800"
                        >
                            Acknowledge
                        </button>
                    @endif
                    @if(! $latestAlert->isResolved())
                        <button
                            wire:click="resolveAlert({{ $latestAlert->id }})"
                            wire:confirm="Mark this alert as resolved?"
                            class="rounded-md border border-success-400 bg-success-100 px-3 py-1 text-xs font-semibold text-success-800 hover:bg-success-200 dark:border-success-600 dark:bg-success-900 dark:text-success-200 dark:hover:bg-success-800"
                        >
                            Resolve
                        </button>
                    @endif
                    <x-filament::link
                        :href="route('filament.admin.resources.app-health-alerts.view', $latestAlert)"
                        color="gray"
                        size="sm"
                    >
                        View Details
                    </x-filament::link>
                </div>
            </div>
        @endif

        {{-- All open alerts list --}}
        @if($openAlerts->count() > 1)
            <div class="mb-4">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">All Open Alerts ({{ $openAlerts->count() }})</p>
                <div class="flex flex-col divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($openAlerts as $alert)
                        <div class="flex items-center gap-3 py-2 text-sm">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $alert->isCritical() ? 'bg-danger-100 text-danger-700 dark:bg-danger-900 dark:text-danger-300' : 'bg-warning-100 text-warning-700 dark:bg-warning-900 dark:text-warning-300' }}">
                                {{ ucfirst($alert->level) }}
                            </span>
                            <span class="flex-1 truncate font-medium text-gray-700 dark:text-gray-300">{{ $alert->title }}</span>
                            <span class="text-xs text-gray-400">{{ $alert->triggered_at->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Threshold summary --}}
        <div class="mt-2 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-900">
            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Health Thresholds</p>
            <div class="grid grid-cols-2 gap-x-6 gap-y-1.5 text-sm sm:grid-cols-3">
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Error Rate Warning</span>
                    <span class="font-mono font-semibold text-gray-700 dark:text-gray-300">{{ $thresholds['warning_error_rate_percent'] }}%</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Error Rate Critical</span>
                    <span class="font-mono font-semibold text-danger-700 dark:text-danger-300">{{ $thresholds['critical_error_rate_percent'] }}%</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">5xx Rate Warning</span>
                    <span class="font-mono font-semibold text-gray-700 dark:text-gray-300">{{ $thresholds['warning_5xx_rate_percent'] }}%</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">5xx Rate Critical</span>
                    <span class="font-mono font-semibold text-danger-700 dark:text-danger-300">{{ $thresholds['critical_5xx_rate_percent'] }}%</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Avg Duration Warning</span>
                    <span class="font-mono font-semibold text-gray-700 dark:text-gray-300">{{ $thresholds['warning_avg_duration_ms'] }}ms</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Avg Duration Critical</span>
                    <span class="font-mono font-semibold text-danger-700 dark:text-danger-300">{{ $thresholds['critical_avg_duration_ms'] }}ms</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Min Requests</span>
                    <span class="font-mono font-semibold text-gray-700 dark:text-gray-300">{{ $thresholds['minimum_requests_for_alert'] }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Alert Window</span>
                    <span class="font-mono font-semibold text-gray-700 dark:text-gray-300">{{ $thresholds['alert_window_minutes'] }}min</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Alerts Enabled</span>
                    <span class="font-mono font-semibold {{ $alertsEnabled ? 'text-success-600 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }}">{{ $alertsEnabled ? 'Yes' : 'No' }}</span>
                </div>
            </div>
            <p class="mt-3 text-xs text-gray-400 dark:text-gray-500">
                To override thresholds, add App Settings with keys like <code>health_warning_error_rate_percent</code>, <code>health_critical_avg_duration_ms</code>, etc.
                Run <code>php artisan api-health:evaluate</code> manually or let the scheduler run every 15 minutes.
            </p>
        </div>

        {{-- Visitor Management alert guidance --}}
        @if($this->showVisitorManagementGuide())
            <div class="mt-4 rounded-lg border border-info-200 bg-info-50 p-4 dark:border-info-800 dark:bg-info-950">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-info-600 dark:text-info-400">Visitor Management Alert Guidance</p>
                <ul class="flex flex-col gap-1">
                    @foreach($this->getVisitorManagementAlertGuidance() as $tip)
                        <li class="flex gap-2 text-sm text-info-700 dark:text-info-300">
                            <x-heroicon-o-light-bulb class="mt-0.5 h-4 w-4 flex-shrink-0" />
                            {{ $tip }}
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-filament::section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         ALERT NOTIFICATIONS
    ═══════════════════════════════════════════════════════════════════════ --}}
    @php
        $notifSettings        = $this->getNotificationSettings();
        $recentNotifications  = $this->getRecentAlertNotifications();
        $notifResourceUrl     = $this->getAlertNotificationsResourceUrl();
        $latestDigest         = $this->getLatestDigestNotification();
        $latestWebhook        = $this->getLatestWebhookNotification();
        $recentFailed         = $this->getRecentFailedNotifications();
    @endphp
    <x-filament::section
        heading="Alert Notifications"
        description="Email, digest, and webhook notification configuration and delivery history for health alerts."
        collapsible
        collapsed
    >
        {{-- Configuration summary --}}
        <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-900">
            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Notification Configuration</p>

            @if(! $notifSettings['notifications_enabled'])
                <div class="flex items-start gap-2 rounded-md border border-warning-200 bg-warning-50 p-3 text-sm text-warning-800 dark:border-warning-700 dark:bg-warning-950 dark:text-warning-300">
                    <x-heroicon-o-bell-slash class="mt-0.5 h-4 w-4 flex-shrink-0" />
                    <span>
                        Alert notifications are <strong>disabled</strong> for this app.
                        Set the <code>health_notifications_enabled</code> App Setting to <code>true</code> to enable email notifications when health alerts are triggered.
                    </span>
                </div>
            @else
                <div class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm sm:grid-cols-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500 dark:text-gray-400">Notifications</span>
                        <x-filament::badge color="success" size="sm">Enabled</x-filament::badge>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500 dark:text-gray-400">Warning Alerts</span>
                        <x-filament::badge :color="$notifSettings['notify_warning'] ? 'warning' : 'gray'" size="sm">
                            {{ $notifSettings['notify_warning'] ? 'On' : 'Off' }}
                        </x-filament::badge>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500 dark:text-gray-400">Critical Alerts</span>
                        <x-filament::badge :color="$notifSettings['notify_critical'] ? 'danger' : 'gray'" size="sm">
                            {{ $notifSettings['notify_critical'] ? 'On' : 'Off' }}
                        </x-filament::badge>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500 dark:text-gray-400">Cooldown</span>
                        <span class="font-mono font-semibold text-gray-700 dark:text-gray-300">{{ $notifSettings['cooldown_minutes'] }}min</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500 dark:text-gray-400">Digest</span>
                        <x-filament::badge :color="$notifSettings['digest_enabled'] ? 'success' : 'gray'" size="sm">
                            {{ $notifSettings['digest_enabled'] ? ucfirst($notifSettings['digest_frequency']) : 'Disabled' }}
                        </x-filament::badge>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500 dark:text-gray-400">Webhook</span>
                        <x-filament::badge :color="$notifSettings['webhook_notifications_enabled'] ? 'info' : 'gray'" size="sm">
                            {{ $notifSettings['webhook_notifications_enabled'] ? 'Enabled' : 'Disabled' }}
                        </x-filament::badge>
                    </div>
                </div>

                {{-- Recipients --}}
                <div class="mt-3">
                    <p class="mb-1 text-xs text-gray-500 dark:text-gray-400">Recipients</p>
                    @if(empty($notifSettings['notification_emails']))
                        <div class="rounded-md border border-warning-200 bg-warning-50 p-2 text-xs text-warning-700 dark:border-warning-700 dark:bg-warning-950 dark:text-warning-300">
                            No recipients configured. Add <code>health_notification_emails</code> in App Settings with comma-separated email addresses to receive notifications.
                        </div>
                    @else
                        <div class="flex flex-wrap gap-1">
                            @foreach($notifSettings['notification_emails'] as $email)
                                <span class="inline-flex items-center gap-1 rounded-full bg-info-100 px-2 py-0.5 text-xs text-info-700 dark:bg-info-900 dark:text-info-300">
                                    <x-heroicon-o-envelope class="h-3 w-3" />
                                    {{ $email }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Webhook URL host + HMAC secret status --}}
                @if($notifSettings['webhook_notifications_enabled'])
                    <div class="mt-3 grid grid-cols-1 gap-2 text-xs sm:grid-cols-2">
                        <div class="flex items-center gap-2">
                            <span class="text-gray-500 dark:text-gray-400">Webhook host</span>
                            @if($notifSettings['webhook_url'])
                                <span class="font-mono text-gray-700 dark:text-gray-300">{{ parse_url($notifSettings['webhook_url'], PHP_URL_HOST) }}</span>
                            @else
                                <span class="text-warning-600 dark:text-warning-400">Not configured</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-gray-500 dark:text-gray-400">HMAC secret</span>
                            <x-filament::badge :color="$notifSettings['has_webhook_secret'] ? 'success' : 'gray'" size="sm">
                                {{ $notifSettings['has_webhook_secret'] ? 'Configured' : 'Not set' }}
                            </x-filament::badge>
                        </div>
                    </div>
                @endif
            @endif

            <p class="mt-3 text-xs text-gray-400 dark:text-gray-500">
                Configure via App Settings:
                <code>health_notifications_enabled</code>,
                <code>health_notification_emails</code>,
                <code>health_notification_digest_enabled</code>,
                <code>health_notification_digest_frequency</code>,
                <code>health_webhook_notifications_enabled</code>,
                <code>health_webhook_url</code>,
                <code>health_webhook_secret</code>.
            </p>
        </div>

        {{-- Latest digest & webhook status --}}
        <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="rounded-md border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-950">
                <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Latest Digest</p>
                @if($latestDigest)
                    <div class="flex items-center gap-2 text-xs">
                        <x-heroicon-o-check-circle class="h-4 w-4 flex-shrink-0 text-success-500" />
                        <span class="text-gray-700 dark:text-gray-300">Sent to {{ $latestDigest->recipient }}</span>
                        <span class="text-gray-400">{{ $latestDigest->sent_at?->diffForHumans() }}</span>
                    </div>
                @else
                    <p class="text-xs text-gray-400 dark:text-gray-500">No digest sent yet. Enable <code>health_notification_digest_enabled</code> and run <code>api-health:send-digest</code>.</p>
                @endif
            </div>
            <div class="rounded-md border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-950">
                <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Latest Webhook</p>
                @if($latestWebhook)
                    @php
                        $whColor = match($latestWebhook->status) {
                            'sent'    => 'text-success-500',
                            'failed'  => 'text-danger-500',
                            'skipped' => 'text-gray-400',
                            default   => 'text-info-500',
                        };
                        $whIcon = match($latestWebhook->status) {
                            'sent'    => 'heroicon-o-check-circle',
                            'failed'  => 'heroicon-o-x-circle',
                            'skipped' => 'heroicon-o-minus-circle',
                            default   => 'heroicon-o-clock',
                        };
                    @endphp
                    <div class="flex items-center gap-2 text-xs">
                        <x-dynamic-component :component="$whIcon" class="h-4 w-4 flex-shrink-0 {{ $whColor }}" />
                        <span class="font-semibold uppercase {{ $whColor }}">{{ $latestWebhook->status }}</span>
                        <span class="text-gray-400">{{ $latestWebhook->created_at->diffForHumans() }}</span>
                    </div>
                @else
                    <p class="text-xs text-gray-400 dark:text-gray-500">No webhook delivery yet. Enable <code>health_webhook_notifications_enabled</code> and set <code>health_webhook_url</code>.</p>
                @endif
            </div>
        </div>

        {{-- Recent notification history --}}
        <div>
            <div class="mb-2 flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Recent Notifications</p>
                <a href="{{ $notifResourceUrl }}" class="text-xs text-primary-600 hover:text-primary-700 dark:text-primary-400">
                    View all →
                </a>
            </div>

            @if($recentNotifications->isEmpty())
                <p class="text-sm text-gray-400 dark:text-gray-500">No notifications sent yet for this app.</p>
            @else
                <div class="flex flex-col divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($recentNotifications as $notif)
                        @php
                            $statusColor = match($notif->status) {
                                'sent'    => 'text-success-600 dark:text-success-400',
                                'failed'  => 'text-danger-600 dark:text-danger-400',
                                'skipped' => 'text-gray-400',
                                default   => 'text-info-600 dark:text-info-400',
                            };
                            $statusIcon = match($notif->status) {
                                'sent'    => 'heroicon-o-check-circle',
                                'failed'  => 'heroicon-o-x-circle',
                                'skipped' => 'heroicon-o-minus-circle',
                                default   => 'heroicon-o-clock',
                            };
                            $notifType    = ($notif->payload['notification_type'] ?? 'alert');
                            $channelLabel = ucfirst($notif->channel).($notifType === 'digest' ? ' Digest' : '');
                        @endphp
                        <div class="flex items-center gap-3 py-2 text-sm">
                            <x-dynamic-component :component="$statusIcon" class="h-4 w-4 flex-shrink-0 {{ $statusColor }}" />
                            <span class="w-14 text-xs font-semibold uppercase {{ $statusColor }}">{{ $notif->status }}</span>
                            <span class="w-20 shrink-0 truncate text-xs text-gray-500 dark:text-gray-400">{{ $channelLabel }}</span>
                            <span class="flex-1 truncate text-xs text-gray-700 dark:text-gray-300">{{ $notif->recipient ?? '—' }}</span>
                            <span class="text-xs text-gray-400">{{ $notif->created_at->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Recent failures panel --}}
        @if($recentFailed->isNotEmpty())
            <div class="mt-4 rounded-md border border-danger-200 bg-danger-50 p-3 dark:border-danger-800 dark:bg-danger-950">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-danger-600 dark:text-danger-400">Recent Failures</p>
                <div class="flex flex-col gap-1">
                    @foreach($recentFailed as $failedNotif)
                        <div class="text-xs text-danger-700 dark:text-danger-300">
                            [{{ ucfirst($failedNotif->channel) }}] {{ $failedNotif->recipient }} — {{ $failedNotif->error_message ? \Illuminate\Support\Str::limit($failedNotif->error_message, 60) : 'Unknown error' }}
                            <span class="text-gray-400">{{ $failedNotif->failed_at?->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-danger-600 dark:text-danger-400">
                    Run <code>php artisan api-health:retry-notifications</code> to retry failed deliveries.
                </p>
            </div>
        @endif
    </x-filament::section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         RECENT ACTIVITY
    ═══════════════════════════════════════════════════════════════════════ --}}
    <x-filament::section
        heading="Recent Activity"
        description="Latest API requests and device check-ins for this app."
        collapsible
        collapsed
    >
        @php $recentLogs = $this->getRecentApiLogs(); @endphp

        @if($recentLogs->isNotEmpty())
            <div class="mb-4">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Recent API Requests</p>
                <div class="flex flex-col divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($recentLogs as $log)
                        @php
                            $statusClass = $log->status_code >= 500
                                ? 'text-red-600 dark:text-red-400'
                                : ($log->status_code >= 400
                                    ? 'text-orange-600 dark:text-orange-400'
                                    : 'text-green-600 dark:text-green-400');
                        @endphp
                        <div class="flex items-center gap-3 py-2 text-sm">
                            <span class="font-mono text-xs font-bold {{ $statusClass }}">{{ $log->status_code }}</span>
                            <span class="font-mono text-xs text-gray-500">{{ $log->method }}</span>
                            <span class="flex-1 truncate font-mono text-xs text-gray-700 dark:text-gray-300">{{ $log->path }}</span>
                            <span class="text-xs text-gray-400">{{ $log->created_at->diffForHumans() }}</span>
                            @if($log->duration_ms)
                                <span class="text-xs text-gray-400">{{ $log->duration_ms }}ms</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <p class="text-sm text-gray-400">No API requests recorded yet. Make your first request to see activity here.</p>
        @endif

        @php $recentCheckIns = $this->getRecentCheckIns(); @endphp
        @if($recentCheckIns->isNotEmpty())
            <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Recent Device Check-ins</p>
                <div class="flex flex-col divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($recentCheckIns as $checkIn)
                        <div class="flex items-center gap-3 py-2 text-sm">
                            <span class="text-xs text-gray-700 dark:text-gray-300">{{ $checkIn->device?->device_identifier ?? 'Unknown' }}</span>
                            <span class="ml-auto text-xs text-gray-400">{{ $checkIn->created_at->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </x-filament::section>

</x-filament-panels::page>
