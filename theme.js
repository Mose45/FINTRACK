// FinTrack Theme Manager

const savedTheme = localStorage.getItem("fintrack-theme") || "light";

document.body.classList.toggle("dark-mode", savedTheme === "dark");

document.addEventListener("click", function (event) {
    const toggle = event.target.closest("#themeToggle");

    if (!toggle) return;

    const isDark = document.body.classList.toggle("dark-mode");

    localStorage.setItem(
        "fintrack-theme",
        isDark ? "dark" : "light"
    );

    toggle.innerHTML = isDark ? "☀️ Light Mode" : "🌙 Dark Mode";
});