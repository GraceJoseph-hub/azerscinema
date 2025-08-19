document.addEventListener("DOMContentLoaded", () => {

  const menuToggle = document.getElementById("menu-toggle");
  const mobileMenu = document.getElementById("mobile-menu");
  const menuIcon = menuToggle.querySelector(".fa-bars");
  const closeIcon = menuToggle.querySelector(".fa-times");

  menuToggle.addEventListener("click", () => {
    const isMenuVisible = mobileMenu.style.display === "flex";

    mobileMenu.style.display = isMenuVisible ? "none" : "flex";
    menuIcon.style.display = isMenuVisible ? "block" : "none";
    closeIcon.style.display = isMenuVisible ? "none" : "block";
  });

    const cart = JSON.parse(localStorage.getItem("cart")) || [];
    let totalCartItems = 0;
    cart.forEach((element) => {
      totalCartItems++;
    });
    const cartCounter = document.querySelector(".cart-count");
    cartCounter.textContent = totalCartItems;
  });
  