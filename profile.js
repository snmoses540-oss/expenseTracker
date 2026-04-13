// profile.js

// Add user profile dynamically
const sidebar = document.querySelector('.sidebar');
const userEmail = sessionStorage.getItem('email') || '';
const userName = sessionStorage.getItem('name') || '';

const profileDiv = document.createElement('div');
profileDiv.className = 'user-profile';
profileDiv.innerHTML = `
  <img src="images/user_placeholder.png" alt="User">
  <div class="user-info">
    <span>${userName}</span>
    <small>${userEmail}</small>
  </div>
`;
sidebar.prepend(profileDiv);

function toggleProfileMenu() {
  const menu = document.getElementById('profileMenu');
  menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
}

// Close dropdown if clicked outside
window.addEventListener('click', function(event){
  if (!event.target.matches('.profile-btn') && !event.target.closest('.dropdown-content')) {
    document.getElementById('profileMenu').style.display = 'none';
  }
});

function toggleProfileMenu() {
    const menu = document.getElementById('profileMenu');
    menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
}
function logout() {
    document.getElementById('logoutModal').style.display = 'flex';
}
function closeLogoutModal() {
    document.getElementById('logoutModal').style.display = 'none';
}
function confirmLogout() {
    window.location.href = 'logout.php';
}
