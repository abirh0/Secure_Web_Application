// scripts/validation.js
document.addEventListener("DOMContentLoaded", () => {
  const form = document.querySelector("form");

  form.addEventListener("submit", function (e) {
    let errors = [];

    const username = form.username.value.trim();
    const password = form.password.value;
    const customData = form.custom_data.value.trim();
    const wordChoice = form.word_choice.value.trim();

    if (!/^[a-zA-Z0-9_]{3,20}$/.test(username)) {
      errors.push("Username must be 3–20 characters (letters, numbers, underscores).");
    }

    if (
      password.length < 8 ||  
      !/[A-Za-z]/.test(password) ||
      !/[0-9]/.test(password)
    ) {
      errors.push("Password must be at least 8 characters and contain both letters and numbers.");
    }

    if (customData === "") {
      errors.push("Please enter your FIFA favourites.");
    }

    if (!/^[a-zA-Z]+$/.test(wordChoice)) {
      errors.push("Word choice must be a single word (letters only).");
    }

    if (errors.length > 0) {
      e.preventDefault(); // stop form submission
      showPopup(errors);
    }
  });

  function showPopup(errors) {
    // Remove existing popup if any
    const existingPopup = document.getElementById("popup");
    if (existingPopup) existingPopup.remove();

    // Create popup
    const popup = document.createElement("div");
    popup.id = "popup";
    popup.className = "popup";
    popup.style.display = "flex";

    popup.innerHTML = `
      <div class="popup-content error-popup">
        <h3>❌ Please fix these errors:</h3>
        <ul style="text-align:left;">
          ${errors.map((err) => `<li>${err}</li>`).join("")}
        </ul>
      </div>
    `;

    document.body.appendChild(popup);

    // Auto close
    setTimeout(() => {
      popup.style.opacity = "0";
      setTimeout(() => popup.remove(), 500);
    }, 4000);
  }
});
