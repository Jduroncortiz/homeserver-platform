// js/menu-toggle.js

document.addEventListener('DOMContentLoaded', () => {
  const menuToggle = document.getElementById('menuToggle');
  const sidebarMenu = document.getElementById('sidebarMenu');
  const powerButton = document.getElementById('powerButton');
  const dropdownMenu = document.getElementById('dropdownMenu');

  menuToggle?.addEventListener('click', () => {
    sidebarMenu?.classList.toggle('open');
  });

  powerButton?.addEventListener('click', () => {
    dropdownMenu?.classList.toggle('open');
  });

  window.addEventListener('click', (e) => {
    if (!e.target.closest('#powerButton')) {
      dropdownMenu?.classList.remove('open');
    }
  });
});
