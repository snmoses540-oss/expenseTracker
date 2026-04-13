// notifications.js

function showNotification(msg, duration=3000) {
  const notif = document.createElement('div');
  notif.className = 'notification';
  notif.innerText = msg;
  document.body.appendChild(notif);
  setTimeout(() => notif.classList.add('show'), 50);
  setTimeout(() => { notif.classList.remove('show'); setTimeout(() => notif.remove(), 500); }, duration);
}

function toggleNotifications(){

let panel = document.getElementById("notificationPanel");

panel.style.display = panel.style.display === "block" ? "none" : "block";

}

function toggleNotifications(){

let panel = document.getElementById("notificationPanel");

if(panel.style.display === "block"){
panel.style.display = "none";
}else{

fetch("mark_notifications_read.php");

panel.style.display = "block";

}

}

function loadNotifications(){

fetch("fetch_notifications.php")
.then(res => res.json())
.then(data => {

let panel = document.getElementById("notificationPanel");

panel.innerHTML="";

data.forEach(n =>{

panel.innerHTML += `
<div class="notification-item">
<p>${n.message}</p>
<small>${n.created_at}</small>
</div>
`;

});

});

}

setInterval(loadNotifications,5000);