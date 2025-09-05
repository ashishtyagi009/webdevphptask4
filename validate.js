document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll("form[data-validate]").forEach(form => {
    form.addEventListener("submit", e => {
      let valid = true;
      form.querySelectorAll("[data-error]").forEach(input => {
        let msg = validate(input);
        if (msg) {
          valid = false;
          showError(input, msg);
        }
      });
      if (!valid) e.preventDefault();
    });
  });

  function validate(input) {
    let v = input.value.trim();
    let type = input.dataset.type;
    if (input.hasAttribute("required") && !v) return "Required.";
    if (type === "username" && !/^[A-Za-z0-9_.-]{3,50}$/.test(v)) return "Invalid username.";
    if (type === "password" && !/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(v)) return "Weak password.";
    return "";
  }

  function showError(input, msg) {
    let small = input.parentElement.querySelector("small.validation-error");
    if (!small) {
      small = document.createElement("small");
      small.className = "validation-error";
      small.style.color = "red";
      input.parentElement.appendChild(small);
    }
    small.textContent = msg;
  }
});
