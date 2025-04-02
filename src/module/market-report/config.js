import NumberFormat from "@/common/format/number-format.js";
import { isMobile } from "@/util/index.js";
const root = getComputedStyle(document.documentElement);
const extraCssText = 'border-radius: 0;box-shadow: 0px 2px 5px 0px rgba(25, 25, 25, 0.1)';
export const optionConfig = {
    price: {
        color: [
            root.getPropertyValue('--lofty-market-report-list-price-color') || '#A8A8A8',
            root.getPropertyValue('--lofty-market-report-sold-price-color') ||'#505050'
        ],
        legend: {
            data: ['List Price', 'Sold Price'],
            left: isMobile ? 0 : 40,
            top: isMobile ? 315: 40,
            icon: 'rect',
            itemWidth: 12,
            itemHeight: 3,
            itemGap: 30
        },
        grid: {
            top: isMobile ? 10 : 100,
            left: isMobile ? 45: 100,
            right: isMobile ? 10 :50,
        },
        xAxis: {
            type: 'category',
            boundaryGap: false,
            data: [],
            axisLine: {
                lineStyle: {
                    color: '#dadada'
                }
            },
            axisLabel: {
                color: '#A8A8A8'
            }
        },
        yAxis: {
            type: 'value',
            scale: true,
            axisLabel: {
                padding: isMobile ? [0, 0, 0, 0]: [0, 10, 0, 0],
                color: '#A8A8A8',
                formatter: function (val) {
                   if(val) {
                       return '$' + (NumberFormat(val, true, 1) || '0')
                   }
                }
            },
            axisLine: {
                show: true,
                lineStyle: {
                    color: '#dadada'
                }
            },
            axisTick: {
                show: true,
                lineStyle: {
                    color: '#A8A8A8'
                }
            },
            splitLine: {
                show: false
            },
        },
        tooltip: {
            trigger: 'axis',
            position: isMobile ? [45, 10] : null,
            extraCssText: extraCssText,
            formatter: function (params) {
                let result = `<div style="color:#A8A8A8">${params[0].axisValue}</div>`;
                params.forEach(item => {
                    const value = '$' + String(item.value).replace(/\B(?=(\d{3})+(?!\d))/g, ",")
                    result += `<div style="color: #191919;margin-top: 10px;padding-right: 20px">${item.seriesName}：${value} </div>`;
                });
                return result;
            }
        },
        series: [
            {
                name: 'List Price',
                data: [],
                type: 'line',
                showSymbol: false,
                symbolSize: 5,
                lineStyle: {
                    width: 3
                },
                areaStyle: {
                    color:  {
                        type: 'linear',
                        x: 0,
                        y: 0,
                        x2: 0,
                        y2: 1,
                        colorStops: [
                            {
                                offset: 0, color: 'rgba(25, 25, 25, 0.15)'
                            },
                            {
                                offset: 1, color: 'rgba(25, 25, 25, 0)'
                            }
                        ]
                    }
                },
            },
            {
                name: 'Sold Price',
                data: [],
                type: 'line',
                showSymbol: false,
                symbolSize: 5,
                lineStyle: {
                    width: 3
                },
                areaStyle: {
                    color:  {
                        type: 'linear',
                        x: 0,
                        y: 0,
                        x2: 0,
                        y2: 1,
                        colorStops: [
                            {
                                offset: 0, color: 'rgba(25, 25, 25, 0.15)'
                            },
                            {
                                offset: 1, color: 'rgba(25, 25, 25, 0)'
                            }
                        ]
                    }
                }
            }
        ]
    },
    day: {
        color: [
            root.getPropertyValue('--lofty-market-report-day-color') ||'#505050'
        ],
        grid: {
            top: isMobile ? 10 : 100,
            left: isMobile ? 30: 60,
            right: isMobile ? 10 :50,
            bottom: isMobile ? 40 :60,
        },
        xAxis: {
            type: 'category',
            data: [],
            axisLine: {
                show: true,
                lineStyle: {
                    color: '#dadada'
                }
            },
            axisLabel: {
                color: '#A8A8A8'
            }
        },
        yAxis: {
            type: 'value',
            axisLabel: {
                padding: isMobile ? [0, 0, 0, 0]: [0, 10, 0, 0],
                color: '#A8A8A8'
            },
            axisLine: {
                show: true,
                lineStyle: {
                    color: '#dadada'
                }
            },
            axisTick: {
                show: true,
                lineStyle: {
                    color: '#A8A8A8'
                }
            },
            splitLine: {
                show: false
            }
        },
        tooltip: {
            trigger: 'axis',
            position: isMobile ? [30, 10] : null,
            extraCssText: extraCssText,
            formatter: function (params) {
                let result = `<div style="color:#A8A8A8">${params[0].axisValue}</div>`;
                params.forEach(item => {
                    result += `<div style="color: #191919;margin-top: 10px;padding-right: 20px">${item.seriesName}：${item.value} </div>`;
                });
                return result;
            }
        },
        series: [
            {
                name: 'Median Days on Market',
                data: [],
                type: 'bar',
                barWidth: isMobile ? 15 : 30
            }
        ]
    },
    inventory: {
        color: [
            root.getPropertyValue('--lofty-market-report-inventory-active-color') || '#A8A8A8',
            root.getPropertyValue('--lofty-market-report-inventory-sold-color') ||'#505050'
        ],
        legend: {
            data: ['Active Listings', 'Sold Listings'],
            left: isMobile ? 0 : 40,
            top: isMobile ? 315: 40,
            icon: 'rect',
            itemWidth: 12,
            itemHeight: 3,
            itemGap: 30
        },
        grid: {
            top: isMobile ? 10 : 100,
            left: isMobile ? 30: 80,
            right: isMobile ? 10 :50
        },
        xAxis: {
            type: 'category',
            data: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            axisLine: {
                show: true,
                lineStyle: {
                    color: '#dadada'
                }
            },
            axisLabel: {
                color: '#A8A8A8'
            }
        },
        yAxis: {
            type: 'value',
            axisLabel: {
                padding: isMobile ? [0, 0, 0, 0]: [0, 10, 0, 0],
                color: '#A8A8A8'
            },
            axisLine: {
                show: true,
                lineStyle: {
                    color: '#dadada'
                }
            },
            axisTick: {
                show: true,
                lineStyle: {
                    color: '#A8A8A8'
                }
            },
            splitLine: {
                show: false
            }
        },
        tooltip: {
            trigger: 'axis',
            position: isMobile ? [30, 10] : null,
            extraCssText: extraCssText,
            formatter: function (params) {
                let result = `<div style="color:#A8A8A8">${params[0].axisValue}</div>`;
                params.forEach(item => {
                    result += `<div style="color: #191919;margin-top: 10px;padding-right: 20px">${item.seriesName}：${item.value} </div>`;
                });
                return result;
            }
        },
        series: [
            {
                name: 'Active Listings',
                data: [],
                type: 'bar',
                barWidth: isMobile ? 10 : 30
            },
            {
                name: 'Sold Listings',
                data: [],
                type: 'bar',
                barWidth: isMobile ? 10 : 30
            }
        ]
    },
}