function initNavbar() {
  const navBtn = document.querySelector(".navbtn button");
  const navbar = document.querySelector(".navbar");

  if (navBtn && navbar) {
    navBtn.addEventListener("click", () => {
      navbar.classList.toggle("active");
    });
  }
}