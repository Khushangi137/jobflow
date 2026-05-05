<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; }
        
        .sidebar {
            position: fixed; left: 0; top: 0; width: 260px; height: 100%;
            background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 20px;
        }
        .sidebar h2 { margin-bottom: 30px; text-align: center; }
        .sidebar a {
            display: block; color: white; text-decoration: none; padding: 12px; margin: 5px 0;
            border-radius: 10px; cursor: pointer;
        }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.2); }
        
        .main { margin-left: 260px; padding: 20px; }
        
        .stats {
            display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px;
        }
        .stat-card {
            background: white; padding: 20px; border-radius: 15px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .stat-number { font-size: 2rem; font-weight: bold; color: #667eea; }
        
        .table-container {
            background: white; border-radius: 15px; padding: 20px; overflow-x: auto;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #667eea; color: white; }
        tr:hover { background: #f5f5f5; }
        
        .status-pending { background: #ffc107; color: #000; padding: 5px 10px; border-radius: 20px; display: inline-block; }
        .status-approved { background: #28a745; color: white; padding: 5px 10px; border-radius: 20px; display: inline-block; }
        .status-rejected { background: #dc3545; color: white; padding: 5px 10px; border-radius: 20px; display: inline-block; }
        
        .btn-approve { background: #28a745; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer; margin: 2px; }
        .btn-reject { background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer; margin: 2px; }
        .btn-refresh { background: #667eea; color: white; border: none; padding: 10px 20px; border-radius: 10px; cursor: pointer; margin-bottom: 20px; }
        
        .modal {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000;
        }
        .modal-content {
            background: white; padding: 2rem; border-radius: 20px; max-width: 500px; width: 90%;
        }
        
        .toast {
            position: fixed; bottom: 20px; right: 20px; background: #28a745; color: white;
            padding: 10px 20px; border-radius: 10px; display: none; z-index: 1000;
        }
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; height: auto; position: relative; }
            .main { margin-left: 0; }
            .stats { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><i class="fas fa-crown"></i> Admin Panel</h2>
        <a onclick="showTab('applications')" class="active">📋 Applications</a>
        <a onclick="showTab('users')">👥 Users</a>
        <a href="index.html" target="_blank">🌐 View Site</a>
    </div>
    
    <div class="main">
        <div class="stats" id="stats">
            <div class="stat-card"><div class="stat-number" id="totalApps">0</div><div>Applications</div></div>
            <div class="stat-card"><div class="stat-number" id="pendingApps">0</div><div>Pending</div></div>
            <div class="stat-card"><div class="stat-number" id="approvedApps">0</div><div>Approved</div></div>
            <div class="stat-card"><div class="stat-number" id="totalUsers">0</div><div>Users</div></div>
        </div>
        
        <button class="btn-refresh" onclick="location.reload()"><i class="fas fa-sync-alt"></i> Refresh</button>
        
        <div id="applicationsTab" class="table-container">
            <h3>📋 Job Applications</h3>
            <table>
                <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Job</th><th>Company</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody id="appsBody"><tr><td colspan="9" style="text-align:center;">Loading...</td></tr></tbody>
            </table>
        </div>
        
        <div id="usersTab" class="table-container" style="display:none;">
            <h3>👥 Registered Users</h3>
             <table>
                <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Registered On</th></tr></thead>
                <tbody id="usersBody"><tr><td colspan="5" style="text-align:center;">Loading...</td></tr></tbody>
             </table>
        </div>
    </div>
    
    <div id="detailModal" class="modal">
        <div class="modal-content">
            <h3>Application Details</h3>
            <div id="detailContent"></div>
            <button onclick="closeModal('detailModal')" style="margin-top:15px; padding:10px; width:100%;">Close</button>
        </div>
    </div>
    
    <div id="toast" class="toast"></div>

    <script>
        const API_BASE = 'http://localhost/jobportal/api/';
        
        async function loadApplications() {
            try {
                const response = await fetch(API_BASE + 'get_applications.php');
                const data = await response.json();
                
                if (data.success) {
                    const apps = data.applications;
                    const tbody = document.getElementById('appsBody');
                    
                    document.getElementById('totalApps').innerHTML = apps.length;
                    document.getElementById('pendingApps').innerHTML = apps.filter(a => a.status === 'pending').length;
                    document.getElementById('approvedApps').innerHTML = apps.filter(a => a.status === 'approved').length;
                    
                    if (apps.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;">No applications yet</td></tr>';
                    } else {
                        tbody.innerHTML = apps.map(app => `
                            <tr>
                                <td>${app.id}</td>
                                <td>${app.applicant_name || '-'}</td>
                                <td>${app.applicant_email || '-'}</td>
                                <td>${app.applicant_phone || '-'}</td>
                                <td>${app.job_title || '-'}</td>
                                <td>${app.company || '-'}</td>
                                <td>${new Date(app.applied_at).toLocaleString()}</td>
                                <td><span class="status-${app.status}">${app.status}</span></td>
                                <td>
                                    <button class="btn-approve" onclick="updateStatus(${app.id}, 'approved')">Approve</button>
                                    <button class="btn-reject" onclick="updateStatus(${app.id}, 'rejected')">Reject</button>
                                    <button class="btn-approve" onclick="viewDetails(${app.id})" style="background:#667eea">View</button>
                                </td>
                            </tr>
                        `).join('');
                    }
                }
            } catch (error) {
                document.getElementById('appsBody').innerHTML = '<tr><td colspan="9" style="text-align:center;color:red;">Error loading. Make sure XAMPP is running.</td></tr>';
            }
        }
        
        async function loadUsers() {
            try {
                const response = await fetch(API_BASE + 'get_users.php');
                const data = await response.json();
                
                if (data.success) {
                    const users = data.users;
                    const tbody = document.getElementById('usersBody');
                    
                    document.getElementById('totalUsers').innerHTML = users.length;
                    
                    if (users.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;">No users registered yet</td></tr>';
                    } else {
                        tbody.innerHTML = users.map(user => `
                            <tr>
                                <td>${user.id}</td>
                                <td>${user.name}</td>
                                <td>${user.email}</td>
                                <td>${user.phone || '-'}</td>
                                <td>${new Date(user.created_at).toLocaleString()}</td>
                            </tr>
                        `).join('');
                    }
                } else {
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;color:red;">Error: ' + (data.message || 'Unknown error') + '</td></tr>';
                }
            } catch (error) {
                console.error('Error loading users:', error);
                document.getElementById('usersBody').innerHTML = '<tr><td colspan="5" style="text-align:center;color:red;">Error loading users. Check if api/get_users.php exists.</td></tr>';
            }
        }
        
        async function updateStatus(id, status) {
            try {
                const response = await fetch(API_BASE + 'update_status.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id, status: status })
                });
                const data = await response.json();
                
                if (data.success) {
                    showToast(`Application ${status}! Notification sent.`);
                    loadApplications();
                } else {
                    showToast('Update failed');
                }
            } catch (error) {
                showToast('Error updating status');
            }
        }
        
        async function viewDetails(id) {
            try {
                const response = await fetch(API_BASE + 'get_applications.php');
                const data = await response.json();
                const app = data.applications.find(a => a.id == id);
                
                if (app) {
                    document.getElementById('detailContent').innerHTML = `
                        <p><strong>Applicant:</strong> ${app.applicant_name}</p>
                        <p><strong>Email:</strong> ${app.applicant_email}</p>
                        <p><strong>Phone:</strong> ${app.applicant_phone}</p>
                        <hr>
                        <p><strong>Job:</strong> ${app.job_title}</p>
                        <p><strong>Company:</strong> ${app.company}</p>
                        <p><strong>Location:</strong> ${app.location}</p>
                        <p><strong>Salary:</strong> ${app.salary}</p>
                        <hr>
                        <p><strong>Applied:</strong> ${new Date(app.applied_at).toLocaleString()}</p>
                        <p><strong>Status:</strong> ${app.status}</p>
                        <hr>
                        <p><strong>Cover Letter:</strong><br>${app.cover_letter || 'No cover letter provided'}</p>
                    `;
                    document.getElementById('detailModal').style.display = 'flex';
                }
            } catch (error) {
                showToast('Error loading details');
            }
        }
        
        function showTab(tab) {
            document.getElementById('applicationsTab').style.display = 'none';
            document.getElementById('usersTab').style.display = 'none';
            document.querySelectorAll('.sidebar a').forEach(a => a.classList.remove('active'));
            
            if (tab === 'applications') {
                document.getElementById('applicationsTab').style.display = 'block';
                document.querySelector('.sidebar a:first-child').classList.add('active');
                loadApplications();
            } else {
                document.getElementById('usersTab').style.display = 'block';
                document.querySelector('.sidebar a:nth-child(2)').classList.add('active');
                loadUsers();
            }
        }
        
        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }
        
        function showToast(msg) {
            const toast = document.getElementById('toast');
            toast.textContent = msg;
            toast.style.display = 'block';
            setTimeout(() => toast.style.display = 'none', 3000);
        }
        
        loadApplications();
        setInterval(() => {
            if (document.getElementById('applicationsTab').style.display !== 'none') {
                loadApplications();
            }
        }, 10000);
    </script>
</body>
</html>