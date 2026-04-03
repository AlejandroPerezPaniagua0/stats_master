/**
 * Stats Master — Vue 3 SPA
 * Customer-Centric Revenue Intelligence Dashboard
 */
(function () {
    'use strict';

    const { createApp, ref, reactive, computed, onMounted, watch, nextTick } = Vue;

    // ─── API Helper ──────────────────────────────────────────────
    // Read API base URL injected by PHP controller via data attribute
    const _appEl = document.getElementById('stats-master-app');
    const API_BASE = (_appEl && _appEl.dataset.apiBase)
        ? _appEl.dataset.apiBase.replace(/\/+$/, '')
        : (() => { console.error('Stats Master: data-api-base not found. API calls will fail.'); return ''; })();

    const API_TOKEN = (_appEl && _appEl.dataset.apiToken) ? _appEl.dataset.apiToken : '';

    const ADMIN_CUSTOMER_URL = (_appEl && _appEl.dataset.adminCustomerUrl)
        ? _appEl.dataset.adminCustomerUrl.replace(/\/+$/, '')
        : '';

    async function api(endpoint, options = {}) {
        let urlStr = endpoint.startsWith('http') ? endpoint : API_BASE + endpoint;
        let url = urlStr;
        if (API_TOKEN) {
            url += (urlStr.includes('?') ? '&' : '?') + '_token=' + encodeURIComponent(API_TOKEN);
        }
        const res = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', ...options.headers },
            ...options,
        });
        if (endpoint.includes('/export')) return res;
        
        const textResponse = await res.text();
        let json;
        try {
            json = JSON.parse(textResponse);
        } catch (e) {
            console.error('Stats Master JSON Parse Error. Server responded with:', textResponse);
            throw new Error('Respuesta inválida del servidor (No es JSON). Revisa la consola o activa el modo debug.');
        }

        if (!json.success) throw new Error(json.error || 'Unknown error');
        return json.data;
    }

    // ─── Format Helpers ──────────────────────────────────────────
    function money(val) {
        return new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' }).format(val || 0);
    }
    function num(val) {
        return new Intl.NumberFormat('es-ES').format(val || 0);
    }
    function pct(val) {
        return (val || 0).toFixed(1) + '%';
    }
    function shortDate(d) {
        if (!d) return '—';
        return new Date(d).toLocaleDateString('es-ES', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    // ─── App ─────────────────────────────────────────────────────
    const app = createApp({
        template: `
        <div class="container-fluid py-4 sm-fade-in">
            <!-- Header -->
            <header class="d-flex justify-content-between align-items-center mb-4 flex-wrap pb-3 border-bottom">
                <div class="mb-2 mb-md-0">
                    <h2 class="h5 text-muted mb-0">Customer-Centric Revenue Intelligence</h2>
                </div>
                <div class="d-flex align-items-center bg-white p-2 rounded border shadow-sm flex-wrap">
                    <div class="d-flex align-items-center px-1">
                        <input type="date" v-model="dateFrom" class="form-control form-control-sm border-0 bg-transparent text-secondary shadow-none" />
                    </div>
                    <span class="text-muted mx-1">→</span>
                    <div class="d-flex align-items-center px-1">
                        <input type="date" v-model="dateTo" class="form-control form-control-sm border-0 bg-transparent text-secondary shadow-none" />
                    </div>
                    <button class="btn btn-primary btn-sm ms-2 d-flex align-items-center" @click="applyDateFilter">
                        <i class="material-icons me-1" style="font-size: 1rem;">filter_alt</i> Apply
                    </button>
                    <button class="btn btn-outline-info btn-sm ms-1 d-flex align-items-center" @click="refreshData" :disabled="loading" title="Forzar actualización (bypassea caché)">
                        <i class="material-icons" :class="{'sm-spin': loading}" style="font-size: 1rem;">refresh</i>
                    </button>
                    <button class="btn btn-light btn-sm ms-1" @click="clearDateFilter">Reset</button>
                </div>
            </header>

            <!-- Tabs -->
            <ul class="nav nav-tabs mb-4 border-bottom-0 pb-1" style="border-bottom: 2px solid #e9ecef !important">
                <li class="nav-item" v-for="tab in tabs" :key="tab.key">
                    <a class="nav-link cursor-pointer" :class="{ 'active fw-bold text-primary': activeTab === tab.key, 'text-muted': activeTab !== tab.key }" @click.prevent="activeTab = tab.key" :style="activeTab === tab.key ? 'border-bottom: 2px solid #25b9d7;' : ''">
                        <span class="me-1">{{ tab.icon }}</span> {{ tab.label }}
                    </a>
                </li>
            </ul>

            <!-- Dashboard Tab -->
            <div v-if="activeTab === 'dashboard'" class="sm-tab-content sm-fade-in">
                <!-- KPI Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-lg-4 col-sm-6 mb-3" v-for="kpi in visibleKpis" :key="kpi.key">
                        <div class="card shadow-sm h-100 border-0">
                            <div class="card-body">
                                <h6 class="text-uppercase text-muted fw-bold mb-2" style="font-size: 0.75rem; letter-spacing: 0.5px;">{{ kpi.label }}</h6>
                                <h3 class="mb-0 text-dark fw-bold" :class="{ 'h4': kpi.small }">{{ kpi.value }}</h3>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <!-- Segment Distribution Chart -->
                    <div class="col-lg-8 mb-4 mb-lg-0">
                        <div class="card shadow-sm border-0 h-100">
                            <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                                <h5 class="card-title fw-bold mb-0">Revenue Trend</h5>
                            </div>
                            <div class="card-body">
                                <div class="sm-chart-wrapper">
                                    <canvas ref="revenueChartCanvas"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card shadow-sm border-0 h-100">
                            <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                                <h5 class="card-title fw-bold mb-0">Customer Segments</h5>
                            </div>
                            <div class="card-body d-flex align-items-center justify-content-center flex-column">
                                <div class="sm-donut-chart-wrapper mb-4">
                                    <canvas ref="segmentChartCanvas"></canvas>
                                </div>
                                <div class="d-flex flex-column w-100" style="max-width: 250px;">
                                    <div v-for="seg in segmentLegend" :key="seg.key" class="d-flex align-items-center mb-2 justify-content-between">
                                        <div class="d-flex align-items-center">
                                            <span class="rounded me-2" :style="{ backgroundColor: seg.color, width: '12px', height: '12px' }"></span>
                                            <span class="text-secondary small">{{ seg.label }}</span>
                                        </div>
                                        <span class="fw-bold small">{{ seg.count }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top Whales -->
                <div class="card shadow-sm border-0 mb-4" v-if="dashboard.top_whales && dashboard.top_whales.length">
                    <div class="card-header bg-white border-bottom pt-4 pb-3">
                        <h5 class="card-title fw-bold mb-0"> Top Whales (VIP Customers)</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 text-muted align-middle">
                            <thead class="table-light"><tr>
                                <th class="text-uppercase small fw-bold">Customer</th>
                                <th class="text-uppercase small fw-bold">Email</th>
                                <th class="text-uppercase small fw-bold">Orders</th>
                                <th class="text-uppercase small fw-bold">Total Spent</th>
                                <th class="text-uppercase small fw-bold">LTV</th>
                                <th class="text-uppercase small fw-bold">Last Order</th>
                            </tr></thead>
                            <tbody>
                                <tr v-for="w in dashboard.top_whales" :key="w.customer_id"
                                    class="cursor-pointer"
                                    @click="openCustomer(w.customer_id)"
                                    title="Ver cliente en PrestaShop">
                                    <td class="fw-medium text-dark">{{ w.full_name }}</td>
                                    <td>{{ w.email }}</td>
                                    <td>{{ w.total_orders }}</td>
                                    <td>{{ money(w.total_spent) }}</td>
                                    <td>{{ money(w.ltv) }}</td>
                                    <td>{{ shortDate(w.last_order_date) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Heatmap Tab -->
            <div v-if="activeTab === 'heatmap'" class="sm-tab-content sm-fade-in">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom pt-4 pb-3">
                        <h5 class="card-title fw-bold mb-0"> Customer Retention Heatmap</h5>
                        <p class="text-muted small mb-0 mt-1">
                            X-axis: Month of last purchase · Y-axis: Order frequency · Color: Average spend intensity
                        </p>
                    </div>
                    <div class="card-body">
                        <div class="sm-heatmap" v-if="heatmap.cells && heatmap.cells.length">
                            <div class="sm-heatmap__grid" :style="heatmapGridStyle">
                                <!-- Column headers -->
                                <div class="sm-heatmap__header"></div>
                                <div v-for="m in heatmap.months" :key="'h-'+m" class="sm-heatmap__header">{{ formatMonth(m) }}</div>
                                <!-- Rows -->
                                <template v-for="bucket in heatmap.frequency_buckets" :key="'r-'+bucket">
                                    <div class="sm-heatmap__row-label">{{ bucket }}</div>
                                    <div v-for="month in heatmap.months" :key="month+'-'+bucket"
                                        class="sm-heatmap__cell"
                                        :class="'is-' + getCellIntensity(month, bucket)"
                                        @mouseenter="showTooltip($event, month, bucket)"
                                        @mouseleave="hideTooltip">
                                        {{ getCellCount(month, bucket) || '' }}
                                    </div>
                                </template>
                            </div>
                            <div class="d-flex flex-wrap justify-content-center mt-4 gap-4">
                                <div class="d-flex align-items-center me-3">
                                    <span class="sm-heatmap__legend-color me-2" style="background:var(--sm-heat-cold)"></span>
                                    <span class="small text-secondary">Cold (<€50)</span>
                                </div>
                                <div class="d-flex align-items-center me-3">
                                    <span class="sm-heatmap__legend-color me-2" style="background:var(--sm-heat-warm)"></span>
                                    <span class="small text-secondary">Warm (€50-€500)</span>
                                </div>
                                <div class="d-flex align-items-center">
                                    <span class="sm-heatmap__legend-color me-2" style="background:var(--sm-heat-hot)"></span>
                                    <span class="small text-secondary">Hot (>€500)</span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-center py-5">
                            <h5 class="text-muted fw-bold">No heatmap data</h5>
                            <p class="text-muted">Complete some orders to see retention patterns here.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Product Buyers Tab -->
            <div v-if="activeTab === 'products'" class="sm-tab-content sm-fade-in">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom pt-4 pb-3">
                        <h5 class="card-title fw-bold mb-0"> Product Buyer Traceability</h5>
                    </div>
                    <div class="card-body">
                        <div class="position-relative mb-4" style="max-width: 500px;">
                            <div class="input-group dropup">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="material-icons text-muted" style="font-size: 1.2rem;">search</i>
                                </span>
                                <input class="form-control border-start-0 ps-0 shadow-none"
                                    v-model="productQuery"
                                    placeholder="Search products by name or ID..."
                                    @input="searchProducts"
                                    @focus="showProductResults = true" />
                            </div>
                            <div class="sm-search-results" v-if="showProductResults && productResults.length">
                                <div v-for="p in productResults" :key="p.id"
                                    class="sm-search-result-item d-flex align-items-center gap-2"
                                    @click="selectProduct(p)">
                                    <span class="text-muted small">#{{ p.id }}</span>
                                    <span class="text-dark">{{ p.name }}</span>
                                </div>
                            </div>
                            
                            <div v-if="selectedProduct" class="d-flex align-items-center mt-3 gap-2">
                                <span class="badge bg-primary text-white px-3 py-2 rounded-pill fw-normal">#{{ selectedProduct.id }} — {{ selectedProduct.name }}</span>
                                <button class="btn btn-link btn-sm text-muted ms-2 p-0 text-decoration-none" @click="clearProduct">✕ Clear</button>
                            </div>
                        </div>

                        <div v-if="productBuyers.length" class="table-responsive">
                            <table class="table table-hover mb-0 text-muted align-middle">
                                <thead class="table-light"><tr>
                                    <th class="text-uppercase small fw-bold">Customer</th>
                                    <th class="text-uppercase small fw-bold">Email</th>
                                    <th class="text-uppercase small fw-bold">Qty Bought</th>
                                    <th class="text-uppercase small fw-bold">Spent on Product</th>
                                    <th class="text-uppercase small fw-bold">Customer LTV</th>
                                    <th class="text-uppercase small fw-bold">Last Purchase</th>
                                </tr></thead>
                                <tbody>
                                    <tr v-for="b in productBuyers" :key="b.customer_id"
                                        class="cursor-pointer"
                                        @click="openCustomer(b.customer_id)"
                                        title="Ver cliente en PrestaShop">
                                        <td class="fw-medium text-dark">{{ b.full_name }}</td>
                                        <td>{{ b.email }}</td>
                                        <td>{{ b.quantity_bought }}</td>
                                        <td>{{ money(b.total_spent_on_product) }}</td>
                                        <td>{{ money(b.customer_ltv) }}</td>
                                        <td>{{ shortDate(b.last_purchase_date) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-else-if="selectedProduct" class="text-center py-5">
                            <p class="text-muted mb-0">No buyers found for this product in the selected period.</p>
                        </div>
                        <div v-else class="text-center py-5">
                            <p class="text-muted mb-0">Search for a product above to see who has purchased it.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customers Tab -->
            <div v-if="activeTab === 'customers'" class="sm-tab-content sm-fade-in">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom pt-4 pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h5 class="card-title fw-bold mb-0"> Customer Intelligence</h5>
                        <div>
                            <button class="btn btn-outline-secondary btn-sm" @click="exportCsv">
                                <i class="material-icons text-muted me-1" style="font-size: 1rem; vertical-align: middle;">download</i> Export CSV
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-3 mb-4">
                            <select class="form-select form-control" style="max-width: 200px;" v-model="customerSegmentFilter" @change="loadCustomers" aria-label="Segment Filter">
                                <option value="">All Segments</option>
                                <option value="whale"> Whales</option>
                                <option value="active"> Active</option>
                                <option value="at_risk"> At Risk</option>
                                <option value="zombie"> Zombies</option>
                                <option value="new"> New</option>
                            </select>
                            <select class="form-select form-control" style="max-width: 200px;" v-model="customerSortBy" @change="loadCustomers" aria-label="Sort By">
                                <option value="total_spent">Sort: Total Spent</option>
                                <option value="total_orders">Sort: Total Orders</option>
                                <option value="last_order_date">Sort: Last Order</option>
                                <option value="days_since_last_order">Sort: Days Inactive</option>
                            </select>
                        </div>

                        <div class="table-responsive" v-if="customers.length">
                            <table class="table table-hover mb-0 text-muted align-middle">
                                <thead class="table-light"><tr>
                                    <th class="text-uppercase small fw-bold cursor-pointer" @click="sortCustomers('email')" :class="{'text-primary': customerSortBy==='email'}">Email</th>
                                    <th class="text-uppercase small fw-bold">Name</th>
                                    <th class="text-uppercase small fw-bold">Company</th>
                                    <th class="text-uppercase small fw-bold cursor-pointer" @click="sortCustomers('total_orders')" :class="{'text-primary': customerSortBy==='total_orders'}">Orders</th>
                                    <th class="text-uppercase small fw-bold cursor-pointer" @click="sortCustomers('total_spent')" :class="{'text-primary': customerSortBy==='total_spent'}">Total Spent</th>
                                    <th class="text-uppercase small fw-bold">AOV</th>
                                    <th class="text-uppercase small fw-bold cursor-pointer" @click="sortCustomers('last_order_date')" :class="{'text-primary': customerSortBy==='last_order_date'}">Last Order</th>
                                    <th class="text-uppercase small fw-bold cursor-pointer" @click="sortCustomers('days_since_last_order')" :class="{'text-primary': customerSortBy==='days_since_last_order'}">Days Ago</th>
                                    <th class="text-uppercase small fw-bold">Segment</th>
                                </tr></thead>
                                <tbody>
                                    <tr v-for="c in customers" :key="c.customer_id"
                                        class="cursor-pointer"
                                        @click="openCustomer(c.customer_id)"
                                        title="Ver cliente en PrestaShop">
                                        <td>{{ c.email }}</td>
                                        <td class="fw-medium text-dark">{{ c.full_name }}</td>
                                        <td>{{ c.company || '—' }}</td>
                                        <td>{{ c.total_orders }}</td>
                                        <td>{{ money(c.total_spent) }}</td>
                                        <td>{{ money(c.avg_order_value) }}</td>
                                        <td>{{ shortDate(c.last_order_date) }}</td>
                                        <td>{{ c.days_since_last_order }}</td>
                                        <td><span class="badge" :class="'sm-badge--'+c.segment">{{ c.segment }}</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-else class="text-center py-5">
                            <h5 class="text-muted fw-bold">No customers found</h5>
                            <p class="text-muted mb-0">Adjust your filters or date range.</p>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-center align-items-center gap-3 mt-4" v-if="customerTotal > customerPerPage">
                            <button class="btn btn-light btn-sm" :disabled="customerPage <= 1" @click="customerPage--; loadCustomers()">← Prev</button>
                            <span class="small text-muted">Page {{ customerPage }} of {{ Math.ceil(customerTotal / customerPerPage) }} </span>
                            <button class="btn btn-light btn-sm" :disabled="customerPage >= Math.ceil(customerTotal / customerPerPage)" @click="customerPage++; loadCustomers()">Next →</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Config Tab -->
            <div v-if="activeTab === 'config'" class="sm-tab-content sm-fade-in">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-bottom pt-4 pb-3">
                        <h5 class="card-title fw-bold mb-0"> Module Configuration</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Segmentation Thresholds -->
                            <div class="col-md-6 mb-4 mb-md-0">
                                <div class="card bg-light border-0 h-100">
                                    <div class="card-body">
                                        <h6 class="fw-bold mb-3 text-secondary"> Segmentation Thresholds</h6>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-muted">Whale LTV Threshold (€)</label>
                                            <input class="form-control" type="number" v-model="config.whale_ltv_threshold" />
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-muted">Zombie Inactivity (months)</label>
                                            <input class="form-control" type="number" v-model="config.zombie_months" />
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-muted">Heatmap Cold Max (€)</label>
                                            <input class="form-control" type="number" v-model="config.heatmap_cold_max" />
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-muted">Heatmap Warm Max (€)</label>
                                            <input class="form-control" type="number" v-model="config.heatmap_warm_max" />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Display Settings -->
                            <div class="col-md-6">
                                <div class="card bg-light border-0 h-100">
                                    <div class="card-body">
                                        <h6 class="fw-bold mb-3 text-secondary"> Display Settings</h6>
                                        <div class="mb-3">
                                            <label class="sm-toggle-label mb-0">
                                                <div class="sm-toggle" :class="{'is-active': config.show_heatmap === '1'}" @click="config.show_heatmap = config.show_heatmap === '1' ? '0' : '1'">
                                                    <div class="sm-toggle__thumb"></div>
                                                </div>
                                                <span class="text-muted fw-bold small">Show Heatmap</span>
                                            </label>
                                        </div>
                                        <div class="mb-3">
                                            <label class="sm-toggle-label mb-0">
                                                <div class="sm-toggle" :class="{'is-active': config.show_product_trace === '1'}" @click="config.show_product_trace = config.show_product_trace === '1' ? '0' : '1'">
                                                    <div class="sm-toggle__thumb"></div>
                                                </div>
                                                <span class="text-muted fw-bold small">Show Product Traceability</span>
                                            </label>
                                        </div>
                                        <div class="mb-0 mt-4">
                                            <label class="form-label small fw-bold text-muted">Analytics Cache TTL (seconds)</label>
                                            <input class="form-control" type="number" v-model="config.cache_ttl" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-4 pt-3 border-top">
                            <button class="btn btn-primary me-2" @click="saveConfig"> Save Configuration</button>
                            <button class="btn btn-outline-secondary" @click="loadConfig"> Revert to Saved</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tooltip -->
            <div v-if="tooltip.visible" class="sm-tooltip" :style="{ left: tooltip.x + 'px', top: tooltip.y + 'px' }">
                <div class="d-flex justify-content-between mb-1 gap-3"><span class="text-muted">Month</span><span class="fw-bold">{{ tooltip.month }}</span></div>
                <div class="d-flex justify-content-between mb-1 gap-3"><span class="text-muted">Frequency</span><span class="fw-bold">{{ tooltip.bucket }}</span></div>
                <div class="d-flex justify-content-between mb-1 gap-3"><span class="text-muted">Customers</span><span class="fw-bold">{{ tooltip.count }}</span></div>
                <div class="d-flex justify-content-between gap-3"><span class="text-muted">Avg Spent</span><span class="fw-bold">{{ money(tooltip.avgSpent) }}</span></div>
            </div>

            <!-- Toast -->
            <div class="sm-toast-container">
                <div v-if="toast.visible" class="sm-toast sm-fade-in" :class="toast.type === 'success' ? 'bg-success' : 'bg-warning text-dark'">
                    <span class="sm-toast__message">{{ toast.message }}</span>
                </div>
            </div>
        </div>
        `,

        setup() {
            // ─── State ───────────────────────────────────────────
            const activeTab = ref('dashboard');
            const tabs = ref([
                { key: 'dashboard', label: 'Dashboard', icon: '' },
                { key: 'heatmap', label: 'Heatmap', icon: '' },
                { key: 'products', label: 'Product Buyers', icon: '' },
                { key: 'customers', label: 'Customers', icon: '' },
                { key: 'config', label: 'Settings', icon: '' },
            ]);

            const dateFrom = ref('');
            const dateTo = ref('');
            const loading = ref(false);

            // Dashboard
            const dashboard = reactive({
                total_revenue: 0, avg_order_value: 0, avg_ltv: 0, churn_rate: 0,
                active_customers: 0, total_customers: 0, whale_count: 0, at_risk_count: 0,
                zombie_count: 0, total_orders: 0, top_whales: [], segment_distribution: {},
            });

            // Revenue
            const revenueData = ref([]);

            // Heatmap
            const heatmap = reactive({ cells: [], months: [], frequency_buckets: [] });

            // Product Buyers
            const productQuery = ref('');
            const productResults = ref([]);
            const showProductResults = ref(false);
            const selectedProduct = ref(null);
            const productBuyers = ref([]);

            // Customers
            const customers = ref([]);
            const customerPage = ref(1);
            const customerPerPage = ref(25);
            const customerTotal = ref(0);
            const customerSegmentFilter = ref('');
            const customerSortBy = ref('total_spent');
            const customerSortDir = ref('DESC');

            // Config
            const config = reactive({});

            // Tooltip
            const tooltip = reactive({ visible: false, x: 0, y: 0, month: '', bucket: '', count: 0, avgSpent: 0 });

            // Toast
            const toast = reactive({ visible: false, message: '', type: 'success' });

            // Chart refs
            const revenueChartCanvas = ref(null);
            const segmentChartCanvas = ref(null);
            let revenueChart = null;
            let segmentChart = null;

            // ─── Computed ────────────────────────────────────────
            const visibleKpis = computed(() => {
                const kpis = [
                    { key: 'revenue', label: 'Total Revenue', value: money(dashboard.total_revenue) },
                    { key: 'aov', label: 'Avg Order Value', value: money(dashboard.avg_order_value) },
                    { key: 'ltv', label: 'Average LTV', value: money(dashboard.avg_ltv) },
                    { key: 'churn_rate', label: 'Churn Rate', value: pct(dashboard.churn_rate), small: true },
                    { key: 'active_customers', label: 'Active Customers', value: num(dashboard.active_customers) },
                    { key: 'total_orders', label: 'Total Orders', value: num(dashboard.total_orders) },
                    { key: 'whale_count', label: ' Whales', value: num(dashboard.whale_count), small: true },
                    { key: 'at_risk_count', label: ' At Risk', value: num(dashboard.at_risk_count), small: true },
                ];
                return kpis;
            });

            const segmentLegend = computed(() => {
                const dist = dashboard.segment_distribution || {};
                return [
                    { key: 'whale', label: 'Whales', count: dist.whale || 0, color: '#6366f1' },
                    { key: 'active', label: 'Active', count: dist.active || 0, color: '#10b981' },
                    { key: 'at_risk', label: 'At Risk', count: dist.at_risk || 0, color: '#f59e0b' },
                    { key: 'zombie', label: 'Zombies', count: dist.zombie || 0, color: '#ef4444' },
                    { key: 'new', label: 'New', count: dist.new || 0, color: '#06b6d4' },
                ];
            });

            const heatmapGridStyle = computed(() => {
                const cols = (heatmap.months || []).length + 1;
                return { gridTemplateColumns: `100px repeat(${cols - 1}, minmax(50px, 1fr))` };
            });

            // ─── API Loaders ─────────────────────────────────────
            function dateParams() {
                const p = {};
                if (dateFrom.value) p.from = dateFrom.value;
                if (dateTo.value) p.to = dateTo.value;
                return p;
            }

            function qs(params) {
                const sp = new URLSearchParams();
                Object.entries(params).forEach(([k, v]) => { if (v !== '' && v != null) sp.set(k, v); });
                const s = sp.toString();
                return s ? '?' + s : '';
            }

            async function loadDashboard(refresh = false) {
                try {
                    const params = dateParams();
                    if (refresh) params.refresh = 1;
                    const data = await api('/dashboard' + qs(params));
                    Object.assign(dashboard, data);
                } catch (e) { showToast(e.message, 'error'); }
            }

            async function loadRevenue(refresh = false) {
                try {
                    const params = dateParams();
                    if (refresh) params.refresh = 1;
                    if (!params.from) {
                        const d = new Date();
                        params.from = new Date(d.setDate(d.getDate() - 30)).toISOString().slice(0, 10);
                        params.to = new Date().toISOString().slice(0, 10);
                    }
                    const data = await api('/revenue' + qs(params));
                    revenueData.value = data.revenue_by_day || [];
                    await nextTick();
                    renderRevenueChart();
                } catch (e) { showToast(e.message, 'error'); }
            }

            async function loadHeatmap() {
                try {
                    const data = await api('/heatmap?months=12');
                    Object.assign(heatmap, data);
                } catch (e) { showToast(e.message, 'error'); }
            }

            async function loadCustomers() {
                try {
                    const params = {
                        ...dateParams(),
                        page: customerPage.value,
                        per_page: customerPerPage.value,
                        sort_by: customerSortBy.value,
                        sort_dir: customerSortDir.value,
                    };
                    if (customerSegmentFilter.value) params.segment = customerSegmentFilter.value;
                    const data = await api('/customers' + qs(params));
                    customers.value = data.customers || [];
                    customerTotal.value = data.total || 0;
                } catch (e) { showToast(e.message, 'error'); }
            }

            async function loadConfig() {
                try {
                    const data = await api('/config');
                    Object.keys(data).forEach(k => { config[k] = data[k]; });
                } catch (e) { showToast(e.message, 'error'); }
            }

            // ─── Actions ────────────────────────────────────────
            async function searchProducts() {
                if (productQuery.value.length < 1) { productResults.value = []; return; }
                try {
                    const data = await api('/products?q=' + encodeURIComponent(productQuery.value));
                    productResults.value = data || [];
                    showProductResults.value = true;
                } catch (e) { productResults.value = []; }
            }

            async function selectProduct(p) {
                selectedProduct.value = p;
                productQuery.value = p.name;
                showProductResults.value = false;
                try {
                    const data = await api('/product-buyers/' + p.id + qs(dateParams()));
                    productBuyers.value = data || [];
                } catch (e) { showToast(e.message, 'error'); }
            }

            function clearProduct() {
                selectedProduct.value = null;
                productQuery.value = '';
                productBuyers.value = [];
            }

            function openCustomer(customerId) {
                if (!ADMIN_CUSTOMER_URL || !customerId) return;
                const url = ADMIN_CUSTOMER_URL.replace('999999999', String(customerId));
                window.open(url, '_blank');
            }

            function sortCustomers(field) {
                if (customerSortBy.value === field) {
                    customerSortDir.value = customerSortDir.value === 'DESC' ? 'ASC' : 'DESC';
                } else {
                    customerSortBy.value = field;
                    customerSortDir.value = 'DESC';
                }
                loadCustomers();
            }

            async function exportCsv() {
                try {
                    const params = { ...dateParams() };
                    if (customerSegmentFilter.value) params.segment = customerSegmentFilter.value;
                    const res = await api('/customers/export' + qs(params));
                    const blob = await res.blob();
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'stats_master_customers_' + new Date().toISOString().slice(0, 10) + '.csv';
                    a.click();
                    URL.revokeObjectURL(url);
                    showToast('CSV exported successfully!', 'success');
                } catch (e) { showToast(e.message, 'error'); }
            }

            async function saveConfig() {
                try {
                    await api('/config', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(config),
                    });
                    showToast('Configuration saved!', 'success');
                } catch (e) { showToast(e.message, 'error'); }
            }

            function applyDateFilter() {
                loadDashboard();
                loadRevenue();
                if (activeTab.value === 'customers') loadCustomers();
                if (selectedProduct.value) selectProduct(selectedProduct.value);
            }

            async function refreshData() {
                loading.value = true;
                await Promise.all([
                    loadDashboard(true),
                    loadRevenue(true),
                    activeTab.value === 'heatmap' ? loadHeatmap() : Promise.resolve(),
                    activeTab.value === 'customers' ? loadCustomers() : Promise.resolve(),
                ]);
                loading.value = false;
                showToast('Datos actualizados (Caché omitida)', 'success');
            }

            function clearDateFilter() {
                dateFrom.value = '';
                dateTo.value = '';
                applyDateFilter();
            }

            // ─── Heatmap Helpers ─────────────────────────────────
            function getCellData(month, bucket) {
                return (heatmap.cells || []).find(c => c.month === month && c.frequency_bucket === bucket);
            }
            function getCellIntensity(month, bucket) {
                const cell = getCellData(month, bucket);
                return cell ? cell.intensity : 'empty';
            }
            function getCellCount(month, bucket) {
                const cell = getCellData(month, bucket);
                return cell ? cell.customer_count : 0;
            }
            function formatMonth(m) {
                const [y, mo] = m.split('-');
                const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                return months[parseInt(mo)-1] + ' ' + y.slice(2);
            }
            function showTooltipFn(e, month, bucket) {
                const cell = getCellData(month, bucket);
                if (!cell) return;
                tooltip.visible = true;
                tooltip.x = e.clientX + 12;
                tooltip.y = e.clientY - 60;
                tooltip.month = formatMonth(month);
                tooltip.bucket = bucket;
                tooltip.count = cell.customer_count;
                tooltip.avgSpent = cell.avg_spent;
            }
            function hideTooltip() {
                tooltip.visible = false;
            }

            // ─── Charts ─────────────────────────────────────────
            function renderRevenueChart() {
                if (!revenueChartCanvas.value) return;
                if (revenueChart) revenueChart.destroy();

                const labels = revenueData.value.map(d => d.day);
                const values = revenueData.value.map(d => d.revenue);

                revenueChart = new Chart(revenueChartCanvas.value, {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Revenue (€)',
                            data: values,
                            borderColor: '#4f46e5',
                            backgroundColor: 'rgba(79, 70, 229, 0.08)',
                            fill: true,
                            tension: 0.4,
                            pointRadius: 2,
                            pointHoverRadius: 5,
                            borderWidth: 2,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#ffffff',
                                titleColor: '#1e293b',
                                bodyColor: '#475569',
                                borderColor: '#e2e8f0',
                                borderWidth: 1,
                                cornerRadius: 8,
                                padding: 12,
                            }
                        },
                        scales: {
                            x: {
                                grid: { color: '#f1f5f9' },
                                ticks: { color: '#94a3b8', font: { size: 10 }, maxTicksLimit: 10 }
                            },
                            y: {
                                grid: { color: '#f1f5f9' },
                                ticks: { color: '#94a3b8', font: { size: 10 }, callback: v => '€' + v.toLocaleString() }
                            }
                        }
                    }
                });
            }

            function renderSegmentChart() {
                if (!segmentChartCanvas.value) return;
                if (segmentChart) segmentChart.destroy();

                const dist = dashboard.segment_distribution || {};
                const labels = ['Whales', 'Active', 'At Risk', 'Zombies', 'New'];
                const values = [dist.whale || 0, dist.active || 0, dist.at_risk || 0, dist.zombie || 0, dist.new || 0];
                const colors = ['#4f46e5', '#059669', '#d97706', '#dc2626', '#0891b2'];

                segmentChart = new Chart(segmentChartCanvas.value, {
                    type: 'doughnut',
                    data: {
                        labels,
                        datasets: [{ data: values, backgroundColor: colors, borderWidth: 0 }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '65%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#ffffff',
                                titleColor: '#1e293b',
                                bodyColor: '#475569',
                                borderColor: '#e2e8f0',
                                borderWidth: 1,
                                cornerRadius: 8,
                                padding: 10,
                            }
                        }
                    }
                });
            }

            // ─── Toast ──────────────────────────────────────────
            function showToast(message, type = 'success') {
                toast.message = message;
                toast.type = type;
                toast.visible = true;
                setTimeout(() => { toast.visible = false; }, 3500);
            }

            // ─── Tab watchers ────────────────────────────────────
            watch(activeTab, async (tab) => {
                if (tab === 'dashboard') { await loadDashboard(); await loadRevenue(); await nextTick(); renderSegmentChart(); }
                if (tab === 'heatmap') loadHeatmap();
                if (tab === 'customers') loadCustomers();
                if (tab === 'config') loadConfig();
            });

            // ─── Init ────────────────────────────────────────────
            onMounted(async () => {
                await loadDashboard();
                await loadRevenue();
                await loadConfig();
                await nextTick();
                renderSegmentChart();
            });

            // Close product results on click outside
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.sm-search')) showProductResults.value = false;
            });

            return {
                activeTab, tabs, dateFrom, dateTo, loading,
                dashboard, revenueData, heatmap,
                productQuery, productResults, showProductResults, selectedProduct, productBuyers,
                customers, customerPage, customerPerPage, customerTotal, customerSegmentFilter, customerSortBy, customerSortDir,
                config,
                tooltip, toast,
                revenueChartCanvas, segmentChartCanvas,
                visibleKpis, segmentLegend, heatmapGridStyle,
                money, num, pct, shortDate,
                applyDateFilter, clearDateFilter,
                loadDashboard, loadRevenue, loadHeatmap, loadCustomers, loadConfig,
                searchProducts, selectProduct, clearProduct, openCustomer, sortCustomers, exportCsv, saveConfig,
                getCellIntensity, getCellCount, formatMonth,
                showTooltip: showTooltipFn, hideTooltip,
            };
        },
    });

    app.mount('#stats-master-app');
})();
