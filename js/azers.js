import { movies } from "./data.js";




document.addEventListener("DOMContentLoaded", () => {
  const cart = JSON.parse(localStorage.getItem("cart")) || [];
  let totalCartItems = 0;
  cart.forEach((element) => {
    totalCartItems++;
  });
  // const cartCounter = document.querySelector(".cart-count");
  // cartCounter.textContent = totalCartItems;

  const nowShowingContainer = document.getElementById("nowShowing");
  const comingSoonContainer = document.getElementById("comingSoon");

  function createMovieCard(movie) {
    const card = document.createElement("a");
    card.className = "movie-card";
    card.href = `detail.html?id=${movie.id}`;
    card.innerHTML = `
    <img src="${movie.image}" alt="${movie.title}">
    <div class="movie-card-content">
      <h3>${movie.title}</h3>
      <a class="book-btn" data-id="${movie.id}" href="detail.php?id=${movie.id}">Book Tickets</a>
    </div>
  `;
    return card;
  }

  movies.forEach((movie) => {
    const card = createMovieCard(movie);
    if (movie.status === "nowShowing") {
      nowShowingContainer.appendChild(card);
    } else {
      comingSoonContainer.appendChild(card);
    }
  });

  const featuredMovie = document.querySelector(".featured-movie");


  featuredMovie.querySelector("h1").innerText = movies[0].title;

  featuredMovie.querySelector("p").innerText = movies[0].description;

  featuredMovie.querySelector("a").href = `detail.php?id=${movies[0].id}`;

  console.log(featuredMovie, movies[1].image);
});


// use queryselector to disable all image elements dragging
document.querySelectorAll("img").forEach((img) => {
  img.addEventListener("dragstart", (e) => {
    e.preventDefault();
  });
});

var swiper = new Swiper(".mySwiperOne", {
  spaceBetween: 30,
  effect: "fade",
  loop: true,
  autoplay: {
    delay: 2500,
    disableOnInteraction: false,
  },

  navigation: {
    nextEl: '.swiper-button-next',
    prevEl: '.swiper-button-prev',
  },
  allowTouchMove: false,
});

var swiper = new Swiper(".mySwiperTwo", {
  effect: "coverflow",
  grabCursor: true,
  centeredSlides: true,
  slidesPerView: "auto",
  loop: true,
  autoplay: {
    delay: 2500,
    disableOnInteraction: false,
  },
  navigation: {
    nextEl: '.swiper-button-next',
    prevEl: '.swiper-button-prev',
  },
  coverflowEffect: {
    rotate: 0,
    stretch: 0,
    depth: 100,
    modifier: 2,
    slideShadows: true,
  },
  allowTouchMove: true,
});