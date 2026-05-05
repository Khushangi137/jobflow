// ==========  ADMIN PANEL ==========

function loadApplications() {
    let applications = localStorage.getItem('allApplications');
    
    if (!applications) {
        applications = [];
    } else {
        applications = JSON.parse(applications);
    }
    
    const tbody = document.getElementById('applicationsBody');
    
    if (applications.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align: center;">No applications yet. Ask users to apply!</td></tr>';
        return;
    }
    
    // Show count in console
    console.log('Loading', applications.length, 'applications');
    
    tbody.innerHTML = applications.map(app => `
        <tr>
            <td>${app.id}</td>
            <td>${app.applicantName}</td>
            <td>${app.applicantEmail}</td>
            <td>${app.applicantPhone}</td>
            <td>${app.jobTitle}</td>
            <td>${app.company}</td>
            <td>${new Date(app.appliedDate).toLocaleString()}</td>
            <td><span style="background: ${app.status === 'pending' ? '#ffc107' : app.status === 'approved' ? '#28a745' : '#dc3545'}; color: white; padding: 5px 10px; border-radius: 20px;">${app.status}</span></td>
            <td>
                <button onclick="approveApp(${app.id})" style="background: #28a745; color: white; border: none; padding: 5px 10px; margin: 2px; cursor: pointer;">Approve</button>
                <button onclick="rejectApp(${app.id})" style="background: #dc3545; color: white; border: none; padding: 5px 10px; margin: 2px; cursor: pointer;">Reject</button>
             </td>
        </tr>
    `).join('');
    
    // Update stats
    document.getElementById('totalApps').innerHTML = applications.length;
    document.getElementById('pendingApps').innerHTML = applications.filter(a => a.status === 'pending').length;
}

function approveApp(id) {
    let applications = JSON.parse(localStorage.getItem('allApplications') || '[]');
    const index = applications.findIndex(a => a.id === id);
    if (index !== -1) {
        applications[index].status = 'approved';
        localStorage.setItem('allApplications', JSON.stringify(applications));
        localStorage.setItem('adminApplications', JSON.stringify(applications));
        loadApplications();
        showToast('Application approved!');
    }
}

function rejectApp(id) {
    let applications = JSON.parse(localStorage.getItem('allApplications') || '[]');
    const index = applications.findIndex(a => a.id === id);
    if (index !== -1) {
        applications[index].status = 'rejected';
        localStorage.setItem('allApplications', JSON.stringify(applications));
        localStorage.setItem('adminApplications', JSON.stringify(applications));
        loadApplications();
        showToast('Application rejected!');
    }
}

function loadUsers() {
    let users = localStorage.getItem('users');
    if (!users) users = [];
    else users = JSON.parse(users);
    
    const tbody = document.getElementById('usersBody');
    if (users.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4">No users registered yet</td></tr>';
        return;
    }
    
    tbody.innerHTML = users.map(user => `
        <tr>
            <td>${user.id}</td>
            <td>${user.name}</td>
            <td>${user.email}</td>
            <td>${user.phone || 'N/A'}</td>
        </tr>
    `).join('');
}

function loadEmails() {
    let emails = localStorage.getItem('emailLogs');
    if (!emails) emails = [];
    else emails = JSON.parse(emails);
    
    const tbody = document.getElementById('emailsBody');
    if (emails.length === 0) {
        tbody.innerHTML = '<tr><td colspan="3">No emails sent yet</td></tr>';
        return;
    }
    
    tbody.innerHTML = emails.map(email => `
        <tr>
            <td>${email.to}</td>
            <td>${email.subject}</td>
            <td>${new Date(email.sentAt).toLocaleString()}</td>
        </tr>
    `).join('');
}

function showSection(section) {
    document.getElementById('applicationsSection').style.display = 'none';
    document.getElementById('usersSection').style.display = 'none';
    document.getElementById('emailsSection').style.display = 'none';
    document.getElementById(`${section}Section`).style.display = 'block';
    
    if (section === 'applications') loadApplications();
    if (section === 'users') loadUsers();
    if (section === 'emails') loadEmails();
}

function showToast(msg) {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.style.display = 'block';
    setTimeout(() => toast.style.display = 'none', 3000);
}

// Load everything
loadApplications();
loadUsers();
loadEmails();

// Auto refresh every 3 seconds
setInterval(() => {
    if (document.getElementById('applicationsSection').style.display !== 'none') {
        loadApplications();
    }
}, 3000);