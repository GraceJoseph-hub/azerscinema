import { snacks } from "./data.js";

document.addEventListener("DOMContentLoaded", () => {
  // get the id query from url
  const urlParams = new URLSearchParams(window.location.search);
  const movieId = urlParams.get("id");

  // // filter the movies array by id
  // const movie = movies.find((movie) => movie.id === parseInt(movieId));

  // document.querySelector(".movie-poster img").src = movie.image;

  // document.querySelector(".movie-meta span").textContent = movie.year;

  // document.querySelector(".movie-meta span:nth-child(2)").textContent =
  //   movie.duration;

  // document.querySelector(".movie-meta span:nth-child(3)").textContent =
  //   movie.category;

  // document.querySelector(".movie-synopsis").textContent = movie.description;

  const cart = JSON.parse(localStorage.getItem("cart")) || [];

  let totalCartItems = 0;
  cart.forEach((element) => {
    totalCartItems++;
  });
  // const cartCounter = document.querySelector(".cart-count");
  // cartCounter.textContent = totalCartItems;

  // check cart if item is already added
  const isMovieInCart = cart.find(
    (item) => item.type === "movie" && item.id === movie.id
  );

  const addMovieToCartBtn = document.querySelector(
    ".movie-description .add-to-cart"
  );

  addMovieToCartBtn.textContent = isMovieInCart
    ? "Remove from Cart"
    : "Add to Cart";

  addMovieToCartBtn.style.backgroundColor = isMovieInCart && "#7e2242";

  addMovieToCartBtn.addEventListener("click", () => {
    const cart = JSON.parse(localStorage.getItem("cart")) || [];

    // check cart if item is already added
    const isMovieInCart = cart.find(
      (item) => item.type === "movie" && item.id === movie.id
    );

    if (isMovieInCart) {
      let totalCartItems = cart.length - 1;

      const updatedCart = cart.filter(
        (item) => !(item.type === "movie" && item.id === movie.id)
      );
      localStorage.setItem("cart", JSON.stringify(updatedCart));
      alert(`${movie.title} movie removed from cart! `);
      addMovieToCartBtn.style.backgroundColor = "#ff4786";
      addMovieToCartBtn.textContent = "Add to Cart";

      const cartCounter = document.querySelector(".cart-count");
      cartCounter.textContent = totalCartItems;

      return;
    }
    let totalCartItems = cart.length + 1;

    cart.push({ ...movie, type: "movie" });
    localStorage.setItem("cart", JSON.stringify(cart));
    alert(`${movie.title} movie added to cart! `);
    addMovieToCartBtn.style.backgroundColor = "#7e2242";
    addMovieToCartBtn.textContent = "Remove from Cart";

    const cartCounter = document.querySelector(".cart-count");
    cartCounter.textContent = totalCartItems;
  });

  // get the snacks container
  const snacksContainer = document.querySelector(".snack-grid");

  // loop through the snacks array
  snacks.forEach((snack) => {
    // create a div element
    const snackElement = document.createElement("div");
    // add a class to the div element
    snackElement.classList.add("snack-card");
    // set the innerHTML of the div element
    snackElement.innerHTML = `
            <img src="${snack.img}" alt="${snack.title}" />
                <div class="snack-info">
                <h3>${snack.title}</h3>
                <p>$${snack.price}</p>
                <button class="add-to-cart">Add to Cart</button>
            </div>
        `;
    // append the div element to the snacks container
    snacksContainer.appendChild(snackElement);

    const isSnackInCart = cart.find(
      (item) => item.type === "snack" && item.id === snack.id
    );

    // get the .add-to-cart button in the snackElement
    const addSnackToCartBtn = snackElement.querySelector(".add-to-cart");

    addSnackToCartBtn.textContent = isSnackInCart
      ? "Remove from Cart"
      : "Add to Cart";

    addSnackToCartBtn.style.backgroundColor = isSnackInCart && "#7e2242";

    addSnackToCartBtn.addEventListener("click", () => {
      addSnackToCart(snack, addSnackToCartBtn);
    });
  });
});

const addSnackToCart = (snack, addSnackToCartBtn) => {
  const cart = JSON.parse(localStorage.getItem("cart")) || [];

  // check cart if item is already added
  const isSnackInCart = cart.find(
    (item) => item.type === "snack" && item.id === snack.id
  );

  console.log("cart.length ===> ", cart.length);

  if (isSnackInCart) {
    let totalCartItems = cart.length - 1;

    const updatedCart = cart.filter(
      (item) => !(item.type === "snack" && item.id === snack.id)
    );
    localStorage.setItem("cart", JSON.stringify(updatedCart));
    alert(`${snack.name} snack removed from cart! `);
    addSnackToCartBtn.style.backgroundColor = "#ff4786";
    addSnackToCartBtn.textContent = "Add to Cart";

    const cartCounter = document.querySelector(".cart-count");
    cartCounter.textContent = totalCartItems;
    return;
  }
  let totalCartItems = cart.length + 1;

  cart.push({ ...snack, type: "snack" });
  localStorage.setItem("cart", JSON.stringify(cart));
  alert(`${snack.name} snack added to cart! `);
  addSnackToCartBtn.style.backgroundColor = "#7e2242";
  addSnackToCartBtn.textContent = "Remove from Cart";

  const cartCounter = document.querySelector(".cart-count");
  cartCounter.textContent = totalCartItems;
};
