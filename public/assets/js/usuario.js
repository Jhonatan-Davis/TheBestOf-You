document.addEventListener("DOMContentLoaded", function () {
  const selects = document.querySelectorAll(".animated-select");

  selects.forEach((select, index) => {
    setTimeout(() => {
      select.classList.add("show");
    }, index * 300);
  });
});
