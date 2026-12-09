function changePlaceholder() {
  const hash = Math.random().toString(36).slice(2, 7);
  const codeInput = document.querySelector("#code");

  if (codeInput) {
    codeInput.setAttribute("placeholder", hash);
  } else {
    throw new DOMException("Did not find input to place the placeholder into.");
  }
}

const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
let animationInterval: ReturnType<typeof setInterval> | undefined;

function updateHashAnimation() {
  clearInterval(animationInterval);
  if (!reducedMotion.matches) {
    changePlaceholder();
    animationInterval = setInterval(changePlaceholder, 500);
  }
}

reducedMotion.addEventListener("change", updateHashAnimation);
updateHashAnimation();
