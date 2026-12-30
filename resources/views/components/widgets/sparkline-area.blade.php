@php($chartHeight = $compact ? 40 : 80)
{{-- Compact (index strip): name and total on the left, a 40px chart filling the rest of the cell. --}}
<div class="{{ $compact ? 'flex flex-col justify-center px-3 py-3 h-full min-w-0 sm:px-4' : 'overflow-hidden h-full aura-card' }}" wire:key="sparkline-area-{{ $widget['slug'] ?? '' }}" @if (!$isCached) wire:init="loadWidget" @endif>
    @if($loaded)
    <div class="{{ $compact ? 'flex gap-4 items-center' : 'flex flex-col justify-between h-full' }}">
        <div class="{{ $compact ? 'min-w-0 sm:shrink-0' : 'flex gap-2 justify-between items-center' }}">
            <span class="{{ $compact ? 'block text-xs' : 'text-sm' }} font-medium text-gray-500 truncate dark:text-gray-400">{{ $this->title() }}</span>
            <span class="{{ $compact ? 'block mt-1 text-xl tracking-tight tabular-nums' : 'text-sm' }} font-semibold text-gray-900 dark:text-white">{{ array_sum($this->values['current']) }}</span>
        </div>

        <div class="{{ $compact ? 'flex-1 ml-auto min-w-0 max-w-md max-sm:hidden' : 'mt-4 aura-card-bleed' }}">
            <div class="w-full">
                <div style="height: {{ $chartHeight }}px;"  x-data="{
              values: {{ json_encode(array_values($this->values['current'])) }},
              labels: {{ json_encode(array_keys($this->values['current'])) }},
              init() {
                  let chart = new window.ApexCharts(this.$refs.chart, this.options)

                  chart.render()

                  this.$watch('values', () => {
                      chart.updateOptions(this.options)
                  })

                  window.dispatchEvent(new Event('resize'));
              },
              get options() {
                  return {
                    chart: {
                      type: 'area',
                      toolbar: false,
                      width: '100%',
                      height: {{ $chartHeight }},

                      sparkline: {
                        enabled: true,
                      },
                    },

                    colors: [getCssVariableValue('--primary-400'), getCssVariableValue('--primary-200')],

                    stroke: {
                      curve: 'smooth',
                      width: 2,
                    },

                    fill: {
                        type: 'gradient',
                        gradient: {
                            shadeIntensity: 1,
                            gradientToColors: [getCssVariableValue('--primary-400'), getCssVariableValue('--primary-200')],
                            opacityFrom: 0.7,
                            opacityTo: 0,
                            stops: [0, 90, 100]
                        }
                    },

                    dataLabels: {
                      enabled: false,
                    },
                    tooltip: {
                      // marker: false,
                    },
                    xaxis: {
                      categories: this.labels,
                      labels: {
                        show: false,
                      },
                      axisBorder: {
                        show: false,
                      },
                      axisTicks: {
                        show: false,
                      },

                    },
                    yaxis: {
                      labels: {
                        show: false,
                      },
                    },
                    grid: {
                      show: false,
                    },

                    series: [{
                      name: 'Current',
                      data: this.values,
                    }, {
                      name: 'Previous',
                      data: {{ json_encode(array_values($this->values['previous'])) }},
                    }],
                  }
                }
              }" class="w-full">
                    <div x-ref="chart"></div>
                </div>

            </div>
        </div>
    </div>
    @elseif($compact)
    {{-- Static placeholder, no pulse: label, total and a flat chart baseline. --}}
    <div class="flex gap-4 items-center" aria-hidden="true">
        <div class="shrink-0">
            <div class="w-24 h-3 bg-gray-100 aura-radius-small dark:bg-gray-700/60"></div>
            <div class="mt-2 w-10 h-6 bg-gray-100 aura-radius-control dark:bg-gray-700/60"></div>
        </div>
        <div class="flex-1 ml-auto max-w-md h-10 bg-gray-50 aura-radius-control max-sm:hidden dark:bg-gray-700/30"></div>
    </div>
    @else
    <div class="animate-pulse" aria-hidden="true">
        <div class="flex justify-between items-center">
            <div class="w-1/3 h-4 bg-gray-100 aura-radius-control dark:bg-gray-700/60"></div>
            <div class="w-10 h-4 bg-gray-100 aura-radius-control dark:bg-gray-700/60"></div>
        </div>
        <div class="mt-6 aura-card-bleed">
            <svg viewBox="0 0 300 80" preserveAspectRatio="none" class="w-full h-16 text-gray-100 dark:text-gray-700/60">
                <defs>
                    <linearGradient id="grad" x1="0%" y1="0%" x2="0%" y2="100%">
                        <stop offset="0%"  style="stop-color:currentColor;stop-opacity:1" />
                        <stop offset="30%"  style="stop-color:currentColor;stop-opacity:0.5" />
                        <stop offset="70%"  style="stop-color:currentColor;stop-opacity:0" />
                    </linearGradient>
                </defs>
                <g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path
                        d="M0 70 Q5 80, 10 60 Q15 65, 20 60 Q25 70, 30 55 Q35 60, 40 50 Q45 70, 50 65 Q55 62, 60 70 Q65 50, 70 65 Q75 60, 80 48 Q85 70, 90 40 Q95 45, 100 50 Q105 60, 110 40 Q115 50, 120 45 Q125 60, 130 55 Q135 65, 140 55 Q145 70, 150 50 Q155 60, 160 55 Q165 70, 170 60 Q175 65, 180 45 Q185 50, 190 45 Q195 35, 200 30 Q205 40, 210 35 Q215 45, 220 40 Q225 50, 230 52 Q235 60, 240 48 Q245 55, 250 40 Q255 65, 260 62 Q265 70, 270 65 Q275 72, 280 55 Q285 65, 290 55 Q295 60, 300 50"
                        fill="url(#grad)" />
                </g>
            </svg>
        </div>
    </div>
    @endif
</div>
