(function () {
	'use strict';

	var charts = {};

	function parseConfig(root) {
		try {
			return JSON.parse(root.getAttribute('data-config') || '{}');
		} catch (error) {
			return null;
		}
	}

	function formatPrice(value) {
		return new Intl.NumberFormat().format(Math.round(value));
	}

	function formatLabel(timestamp) {
		return new Date(timestamp * 1000).toLocaleString();
	}

	function buildUrl(restBase, coinId, period) {
		var url = new URL(restBase + coinId, window.location.origin);
		url.searchParams.set('period', period);
		return url.toString();
	}

	function destroyChart(chartId) {
		if (charts[chartId]) {
			charts[chartId].destroy();
			delete charts[chartId];
		}
	}

	function renderChart(chartId, config, payload) {
		var canvas = document.getElementById(chartId);
		var root = document.querySelector('[data-chart-root="' + chartId + '"]');
		if (!canvas || !root || !config) {
			return;
		}

		var emptyEl = root.querySelector('.coin-price-chart__empty');
		var points = payload && payload.points ? payload.points : [];

		if (!points.length) {
			destroyChart(chartId);
			canvas.style.display = 'none';
			if (emptyEl) {
				emptyEl.hidden = false;
			}
			return;
		}

		canvas.style.display = 'block';
		if (emptyEl) {
			emptyEl.hidden = true;
		}

		var labels = points.map(function (point) {
			return formatLabel(point.timestamp);
		});

		destroyChart(chartId);

		charts[chartId] = new Chart(canvas, {
			type: 'line',
			data: {
				labels: labels,
				datasets: [
					{
						label: config.labels.buy,
						data: points.map(function (point) {
							return point.buy_price;
						}),
						borderColor: '#1a3a5c',
						backgroundColor: 'rgba(26, 58, 92, 0.08)',
						tension: 0.25,
						pointRadius: 2,
						pointHoverRadius: 4
					},
					{
						label: config.labels.sell,
						data: points.map(function (point) {
							return point.sell_price;
						}),
						borderColor: '#0d7a3e',
						backgroundColor: 'rgba(13, 122, 62, 0.08)',
						tension: 0.25,
						pointRadius: 2,
						pointHoverRadius: 4
					}
				]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				interaction: {
					mode: 'index',
					intersect: false
				},
				plugins: {
					legend: {
						display: true,
						position: 'top'
					},
					tooltip: {
						callbacks: {
							label: function (context) {
								return context.dataset.label + ': ' + formatPrice(context.parsed.y) + ' ' + config.labels.currency;
							}
						}
					}
				},
				scales: {
					y: {
						ticks: {
							callback: function (value) {
								return formatPrice(value);
							}
						}
					},
					x: {
						ticks: {
							maxRotation: 0,
							autoSkip: true,
							maxTicksLimit: 8
						}
					}
				}
			}
		});
	}

	function loadChart(root, coinId, period) {
		var config = parseConfig(root);
		if (!config) {
			return;
		}

		fetch(buildUrl(config.restBase, coinId, period))
			.then(function (response) {
				if (!response.ok) {
					throw new Error('Request failed');
				}
				return response.json();
			})
			.then(function (payload) {
				renderChart(config.chartId, config, payload);
			})
			.catch(function () {
				renderChart(config.chartId, config, { points: [] });
			});
	}

	function setActivePeriod(root, period) {
		root.querySelectorAll('.coin-price-chart__period').forEach(function (button) {
			button.classList.toggle('is-active', button.dataset.period === period);
		});
	}

	function rootIsHidden(root) {
		return Boolean(root.closest('[hidden]'));
	}

	function loadRootChart(root) {
		var config = parseConfig(root);
		if (!config) {
			return;
		}

		loadChart(root, config.coinId, config.period);
		root.dataset.loaded = 'true';
	}

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('.coin-price-chart-wrap[data-config]').forEach(function (root) {
			if (rootIsHidden(root)) {
				return;
			}

			loadRootChart(root);
		});

		document.addEventListener('click', function (event) {
			var toggle = event.target.closest('.coin-price-table__chart-toggle');
			var button;
			var row;
			var root;

			if (toggle) {
				row = document.getElementById(toggle.dataset.chartToggle);
				if (!row) {
					return;
				}

				row.hidden = !row.hidden;
				toggle.setAttribute('aria-expanded', row.hidden ? 'false' : 'true');
				root = row.querySelector('.coin-price-chart-wrap[data-config]');

				if (!row.hidden && root && root.dataset.loaded !== 'true') {
					loadRootChart(root);
				} else if (!row.hidden) {
					root = row.querySelector('.coin-price-chart-wrap[data-config]');
					if (root && charts[root.dataset.chartRoot]) {
						charts[root.dataset.chartRoot].resize();
					}
				}
				return;
			}

			button = event.target.closest('.coin-price-chart__period');
			if (!button) {
				return;
			}

			var groupId = button.dataset.group;
			if (groupId) {
				var group = document.querySelector('[data-group-id="' + groupId + '"]');
				if (!group) {
					return;
				}

				setActivePeriod(group, button.dataset.period);
				group.querySelectorAll('.coin-price-chart-wrap[data-config]').forEach(function (root) {
					var config = parseConfig(root);
					if (config) {
						loadChart(root, config.coinId, button.dataset.period);
					}
				});
				return;
			}

			var chartId = button.dataset.chart;
			var root = document.querySelector('[data-chart-root="' + chartId + '"]');
			if (!root) {
				return;
			}

			var select = root.querySelector('.coin-price-chart__coin-select');
			var config = parseConfig(root);
			var coinId = select ? select.value : config.coinId;

			setActivePeriod(root, button.dataset.period);
			loadChart(root, coinId, button.dataset.period);
		});

		document.addEventListener('change', function (event) {
			var select = event.target.closest('.coin-price-chart__coin-select');
			if (!select) {
				return;
			}

			var chartId = select.dataset.chart;
			var root = document.querySelector('[data-chart-root="' + chartId + '"]');
			if (!root) {
				return;
			}

			var active = root.querySelector('.coin-price-chart__period.is-active');
			var period = active ? active.dataset.period : parseConfig(root).period;

			loadChart(root, select.value, period);
		});
	});
})();
