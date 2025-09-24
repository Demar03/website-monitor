<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Website Monitor') }}</title>
    
    <!-- Vue 3 CDN -->
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <!-- Axios for API calls -->
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    
    <!-- Basic Styles -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f5f5f5;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .main-content {
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        
        select, input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        
        select:focus, input:focus {
            outline: none;
            border-color: #007bff;
        }
        
        .websites-list {
            margin-top: 30px;
        }
        
        .website-item {
            display: block;
            padding: 15px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            margin-bottom: 10px;
            text-decoration: none;
            color: #007bff;
            transition: background-color 0.2s;
        }
        
        .website-item:hover {
            background: #e9ecef;
            text-decoration: underline;
        }
        
        .website-status {
            float: right;
            font-size: 12px;
            padding: 2px 8px;
            border-radius: 12px;
            font-weight: bold;
        }
        
        .status-up {
            background: #d4edda;
            color: #155724;
        }
        
        .status-down {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-unknown {
            background: #fff3cd;
            color: #856404;
        }
        
        .loading {
            text-align: center;
            padding: 20px;
            color: #666;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        
        .modal-content {
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            max-width: 500px;
            width: 90%;
        }
        
        .modal-buttons {
            margin-top: 20px;
            text-align: right;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 10px;
            font-size: 14px;
        }
        
        .btn-primary {
            background: #007bff;
            color: #fff;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: #fff;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }
    </style>
</head>
<body>
    <div id="app">
        <div class="container">
            <div class="header">
                <h1>Website Monitoring Dashboard</h1>
                <p>Monitor your websites and get alerts when they go down</p>
            </div>
            
            <div class="main-content">
                <div class="form-group">
                    <label for="clientSelect">Select Client:</label>
                    <select 
                        id="clientSelect" 
                        v-model="selectedClientId" 
                        @change="onClientChange"
                        :disabled="loading"
                    >
                        <option value="">-- Select a client --</option>
                        <option 
                            v-for="client in clients" 
                            :key="client.id" 
                            :value="client.id"
                        >
                            @{{ client.email }} @{{ client.name ? '(' + client.name + ')' : '' }}
                        </option>
                    </select>
                </div>
                
                <div v-if="error" class="error">
                    @{{ error }}
                </div>
                
                <div v-if="loading" class="loading">
                    Loading...
                </div>
                
                <div v-if="selectedClientId && websites.length > 0" class="websites-list">
                    <h3>Websites for @{{ getSelectedClientEmail() }}:</h3>
                    <ul style="list-style: none; padding: 0;">
                        <li v-for="website in websites" :key="website.id">
                            <a 
                                href="#" 
                                class="website-item"
                                @click.prevent="confirmVisitWebsite(website)"
                            >
                                @{{ website.url }}
                                <span 
                                    class="website-status"
                                    :class="'status-' + website.status"
                                >
                                    @{{ website.status.toUpperCase() }}
                                </span>
                            </a>
                        </li>
                    </ul>
                </div>
                
                <div v-if="selectedClientId && websites.length === 0 && !loading" class="empty-state">
                    <p>No websites found for this client.</p>
                </div>
            </div>
        </div>
        
        <!-- Confirmation Modal -->
        <div v-if="showModal" class="modal" @click.self="closeModal">
            <div class="modal-content">
                <h3>Confirm Navigation</h3>
                <p>You are about to visit @{{ modalWebsite && modalWebsite.url }}. Do you want to continue?</p>
                
                <div class="modal-buttons">
                    <button class="btn btn-secondary" @click="closeModal">Cancel</button>
                    <button class="btn btn-primary" @click="visitWebsite">Continue</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const { createApp } = Vue;
        
        // Configure axios defaults
        axios.defaults.baseURL = '/api';
        axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
        
        // Add CSRF token to requests
        const token = document.querySelector('meta[name="csrf-token"]');
        if (token) {
            axios.defaults.headers.common['X-CSRF-TOKEN'] = token.getAttribute('content');
        }
        
        createApp({
            data() {
                return {
                    clients: [],
                    websites: [],
                    selectedClientId: '',
                    loading: false,
                    error: null,
                    showModal: false,
                    modalWebsite: null
                };
            },
            
            methods: {
                async loadClients() {
                    try {
                        this.loading = true;
                        this.error = null;
                        
                        const response = await axios.get('/clients');
                        this.clients = response.data.data;
                    } catch (error) {
                        this.error = 'Failed to load clients: ' + (error.response?.data?.message || error.message);
                        console.error('Error loading clients:', error);
                    } finally {
                        this.loading = false;
                    }
                },
                
                async onClientChange() {
                    if (!this.selectedClientId) {
                        this.websites = [];
                        return;
                    }
                    
                    try {
                        this.loading = true;
                        this.error = null;
                        
                        const response = await axios.get(`/clients/${this.selectedClientId}/websites`);
                        this.websites = response.data.data.websites;
                    } catch (error) {
                        this.error = 'Failed to load websites: ' + (error.response?.data?.message || error.message);
                        this.websites = [];
                        console.error('Error loading websites:', error);
                    } finally {
                        this.loading = false;
                    }
                },
                
                getSelectedClientEmail() {
                    const client = this.clients.find(c => c.id == this.selectedClientId);
                    return client ? client.email : '';
                },
                
                confirmVisitWebsite(website) {
                    this.modalWebsite = website;
                    this.showModal = true;
                },
                
                closeModal() {
                    this.showModal = false;
                    this.modalWebsite = null;
                },
                
                visitWebsite() {
                    if (this.modalWebsite) {
                        let url = this.modalWebsite.url;
                        
                        // Add protocol if not present
                        if (!/^https?:\/\//i.test(url)) {
                            url = 'https://' + url;
                        }
                        
                        // Open in new tab
                        window.open(url, '_blank');
                    }
                    
                    this.closeModal();
                }
            },
            
            mounted() {
                this.loadClients();
            }
        }).mount('#app');
    </script>
</body>
</html>