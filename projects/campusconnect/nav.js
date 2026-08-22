  const navBtn = document.querySelector(".navbtn button");
  const navbar = document.querySelector(".navbar");

  navBtn.addEventListener("click", () => {
    navbar.classList.toggle("active");
  });