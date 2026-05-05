// ==========  SCRIPT ==========
const API_BASE = 'http://localhost/jobportal/api/';
let currentUser = null;
let selectedJob = null;


const jobData = [
    { id: 1, title: "Frontend Developer", company: "Tech Innovations", location: "Bangalore", salary: "₹15-25 LPA", skills: "React, TypeScript", category: "IT", featured: true },
    { id: 2, title: "Backend Developer", company: "Software Solutions", location: "Pune", salary: "₹8-18 LPA", skills: "Java, Spring", category: "IT", featured: false },
    { id: 3, title: "Computer Teacher", company: "Delhi Public School", location: "Delhi", salary: "₹5-9 LPA", skills: "Teaching, Python", category: "Teaching", featured: false },
    { id: 4, title: "HR Manager", company: "Global Corp", location: "Mumbai", salary: "₹9-18 LPA", skills: "HR, Recruitment", category: "HR", featured: true },
    { id: 5, title: "Project Manager", company: "Enterprise Solutions", location: "Chennai", salary: "₹15-30 LPA", skills: "Agile, Scrum", category: "Management", featured: true },
    { id: 6, title: "Sales Manager", company: "FinTech Solutions", location: "Delhi", salary: "₹8-20 LPA", skills: "Sales, BD", category: "Sales", featured: false },
    { id: 7, title: "Remote Developer", company: "Digital Nomads", location: "Remote", salary: "₹10-22 LPA", skills: "Node.js, React", category: "Remote", featured: true },
    { id: 8, title: "Math Professor", company: "IIT Delhi", location: "Delhi", salary: "₹12-22 LPA", skills: "Math, PhD", category: "Teaching", featured: true }
];

// ========== LOAD JOBS FROM DATABASE ==========
async function loadJobsFromDB() {
    try {
        const response = await fetch(API_BASE + 'get_jobs.php');
        const data = await response.json();
        
        if (data.success && data.jobs && data.jobs.length > 0) {
            displayJobs(data.jobs);
            console.log('Loaded ' + data.jobs.length + ' jobs from database');
        } else {
            console.log('No jobs in database, using local data');
            displayJobs(jobData);
        }
    } catch (error) {
        console.log('Error loading from database, using local data');
        displayJobs(jobData);
    }
}

// ========== DISPLAY JOBS ==========
function displayJobs(jobs) {
    const grid = document.getElementById('jobsGrid');
    if (!grid) return;
    
    if (jobs.length === 0) {
        grid.innerHTML = '<div style="text-align:center; padding:50px;">No jobs found</div>';
        return;
    }
    
    let html = '';
    for (let i = 0; i < jobs.length; i++) {
        const job = jobs[i];
        html += `
            <div class="job-card">
                ${job.featured == 1 ? '<div class="featured-badge">Featured</div>' : ''}
                <div class="job-title">${job.title}</div>
                <div class="job-company">${job.company}</div>
                <div class="job-info">
                    <span> ${job.location}</span>
                    <span> ${job.salary}</span>
                </div>
                <div class="skills">
                    ${(job.skills || '').split(',').map(s => `<span class="skill">${s.trim()}</span>`).join('')}
                </div>
                <button onclick="openApplyForm(${job.id})" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; padding: 10px 20px; border-radius: 25px; cursor: pointer; font-weight: 600; width: 100%; margin-top: 10px;">Apply Now</button>
            </div>
        `;
    }
    grid.innerHTML = html;
}

// ========== SEARCH JOBS ==========
function searchJobs() {
    // Get elements safely
    const searchInput = document.getElementById('searchInput');
    const locationInput = document.getElementById('locationInput');
    
    // Check if elements exist
    if (!searchInput) {
        console.error("searchInput element not found!");
        alert("Error: Search input not found");
        return;
    }
    
    if (!locationInput) {
        console.error("locationInput element not found!");
        alert("Error: Location input not found");
        return;
    }
    
    const searchTerm = searchInput.value.trim();
    const location = locationInput.value.trim();
    
    if (searchTerm === "" && location === "") {
        alert("Please enter job title or location to search");
        return;
    }
    
    alert("Searching for: " + (searchTerm || "any job") + " in " + (location || "any location"));
    
    // Refresh page to show all jobs (simple fix)
    location.reload();
}
// ========== FILTER BY CATEGORY ==========
async function filterByCategory(category) {
    showToast(`Loading ${category} jobs...`);
    
    try {
        const response = await fetch(API_BASE + 'get_jobs.php');
        const data = await response.json();
        
        if (data.success && data.jobs) {
            let filtered;
            
            if (category === 'Remote') {
                filtered = data.jobs.filter(job => job.location === 'Remote');
            } else {
                filtered = data.jobs.filter(job => job.category === category);
            }
            
            if (filtered.length === 0) {
                document.getElementById('jobsGrid').innerHTML = '<div style="text-align:center; padding:50px;">❌ No jobs found in this category.</div>';
                showToast(`No ${category} jobs available`);
            } else {
                displayJobs(filtered);
                showToast(`Showing ${filtered.length} ${category} jobs`);
            }
        }
    } catch (error) {
        console.error('Filter error:', error);
        showToast('Filter failed');
    }
}

// ========== OPEN APPLY FORM ==========
function openApplyForm(jobId) {
    if (!currentUser) {
        alert('Please login first to apply for jobs');
        showLogin();
        return;
    }
    
    // Get job from API or local
    fetch(API_BASE + 'get_jobs.php')
        .then(r => r.json())
        .then(data => {
            let job;
            if (data.success && data.jobs) {
                job = data.jobs.find(j => j.id == jobId);
            }
            if (!job) {
                job = jobData.find(j => j.id == jobId);
            }
            
            if (job) {
                selectedJob = job;
                document.getElementById('applyJobInfo').innerHTML = `<strong>${job.title}</strong> at ${job.company} (${job.salary})`;
                document.getElementById('applicantName').value = currentUser.name || '';
                document.getElementById('applicantEmail').value = currentUser.email || '';
                document.getElementById('applicantPhone').value = currentUser.phone || '';
                document.getElementById('applyModal').style.display = 'flex';
            }
        });
}

// ========== SUBMIT APPLICATION ==========
async function submitApplication() {
    const name = document.getElementById('applicantName').value;
    const email = document.getElementById('applicantEmail').value;
    const phone = document.getElementById('applicantPhone').value;
    
    if (!name || !email || !phone) {
        alert('Please fill all required fields');
        return;
    }
    
    if (!/^[0-9]{10}$/.test(phone)) {
        alert('Phone number must be exactly 10 digits');
        return;
    }
    
    try {
        const response = await fetch(API_BASE + 'apply.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                job_id: selectedJob.id,
                job_title: selectedJob.title,
                company: selectedJob.company,
                location: selectedJob.location,
                salary: selectedJob.salary,
                applicant_name: name,
                applicant_email: email,
                applicant_phone: phone,
                cover_letter: ''
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert('Application submitted successfully for ' + selectedJob.title);
            closeModal('applyModal');
        } else {
            alert(data.message);
        }
    } catch (error) {
        alert('Application failed');
    }
}

// ========== SIGNUP ==========
async function doSignup() {
    const name = document.getElementById('signupName').value;
    const email = document.getElementById('signupEmail').value;
    const password = document.getElementById('signupPassword').value;
    const phone = document.getElementById('signupPhone').value;
    
    if (!name || !email || !password) {
        alert('Please fill all fields');
        return;
    }
    
    if (phone && !/^[0-9]{10}$/.test(phone)) {
        alert('Phone number must be exactly 10 digits');
        return;
    }
    
    try {
        const response = await fetch(API_BASE + 'register.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ name, email, password, phone })
        });
        const data = await response.json();
        
        if (data.success) {
            alert('Registration successful! Please login.');
            closeModal('signupModal');
        } else {
            alert(data.message);
        }
    } catch (error) {
        alert('Registration failed');
    }
}

// ========== LOGIN ==========
async function doLogin() {
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    
    if (!email || !password) {
        alert('Please enter email and password');
        return;
    }
    
    try {
        const response = await fetch(API_BASE + 'login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
        });
        
        const data = await response.json();
        
        if (data.success) {
            currentUser = data.user;
            localStorage.setItem('job_currentUser', JSON.stringify(currentUser));
            updateUI();
            closeModal('loginModal');
            alert('Welcome ' + currentUser.name);
        } else {
            alert(data.message);
        }
    } catch (error) {
        alert('Login failed');
    }
}

// ========== LOGOUT ==========
function logout() {
    currentUser = null;
    localStorage.removeItem('job_currentUser');
    updateUI();
    document.getElementById('myApplicationsPage').style.display = 'none';
    document.querySelector('.jobs-section').style.display = 'block';
    alert('Logged out');
}

// ========== SHOW MY APPLICATIONS ==========
async function showMyApplications() {
    if (!currentUser) {
        alert('Please login first');
        showLogin();
        return;
    }
    
    document.querySelector('.jobs-section').style.display = 'none';
    document.getElementById('myApplicationsPage').style.display = 'block';
    document.getElementById('applicationsList').innerHTML = '<div style="text-align:center; padding:50px;">Loading...</div>';
    
    try {
        const response = await fetch(API_BASE + 'get_user_applications.php');
        const data = await response.json();
        
        const container = document.getElementById('applicationsList');
        
        if (data.success && data.applications && data.applications.length > 0) {
            container.innerHTML = data.applications.map(app => `
                <div class="application-item ${app.status}">
                    <div class="application-title">${app.job_title}</div>
                    <div class="application-company">${app.company} | ${app.location}</div>
                    <div class="application-company">💰 ${app.salary}</div>
                    <div><span class="application-status status-${app.status}-box">${app.status.toUpperCase()}</span></div>
                    <div class="application-date">Applied on: ${new Date(app.applied_at).toLocaleDateString()}</div>
                </div>
            `).join('');
        } else {
            container.innerHTML = '<div style="text-align:center; padding:50px;">No applications yet.</div>';
        }
    } catch (error) {
        document.getElementById('applicationsList').innerHTML = '<div style="text-align:center; padding:50px; color:red;">Error loading applications</div>';
    }
}

// ========== CLOSE MY APPLICATIONS ==========
function closeMyApplications() {
    document.querySelector('.jobs-section').style.display = 'block';
    document.getElementById('myApplicationsPage').style.display = 'none';
}

// ========== UPDATE UI ==========
function updateUI() {
    const authDiv = document.getElementById('authButtons');
    if (currentUser) {
        authDiv.innerHTML = `
            <span style="margin-right: 10px;">Welcome, ${currentUser.name}</span>
            <button class="btn-myapps" onclick="showMyApplications()">My Applications</button>
            <button class="btn-login" onclick="logout()">Logout</button>
        `;
    } else {
        authDiv.innerHTML = `
            <button class="btn-login" onclick="showLogin()">Login</button>
            <button class="btn-signup" onclick="showSignup()">Sign Up</button>
        `;
    }
}

// ========== MODAL FUNCTIONS ==========
function showLogin() { document.getElementById('loginModal').style.display = 'flex'; }
function showSignup() { document.getElementById('signupModal').style.display = 'flex'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }

// ========== INITIALIZE ==========
// Load jobs from database
loadJobsFromDB();

// Check saved user
const savedUser = localStorage.getItem('job_currentUser');
if (savedUser) {
    currentUser = JSON.parse(savedUser);
    updateUI();
}