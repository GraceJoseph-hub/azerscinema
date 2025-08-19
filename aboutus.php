<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Azers - About Us</title>
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css"
    />
     <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
      crossorigin="anonymous"
    />
    <link rel="stylesheet" href="css/aboutus.css" />
    <link rel="stylesheet" href="css/navbarr.css" />
  </head>

  <body>
  <?php include 'navbar.php';?>

    <main class="about-us-content">
      <section class="about-hero">
        <h1>About Azers</h1>
        <p>Your premier destination for movie tickets and entertainment</p>
      </section>

      <section class="about-description">
        <h2>Our Story</h2>
        <p>
          Azers cinema was founded in 2023 with a simple mission: to make
          movie-going an effortless and enjoyable experience for everyone. We
          believe in the magic of cinema and its power to bring people together,
          inspire, and entertain.
        </p>
      </section>

      <section class="about-features">
        <h2>Why Choose Azers?</h2>
        <div class="feature-grid">
          <div class="feature-card">
            <h3>Easy Booking</h3>
            <p>Book your tickets in just a few clicks, anytime, anywhere.</p>
          </div>
          <div class="feature-card">
            <h3>Wide Selection</h3>
            <p>Access to a vast array of movies across multiple theaters.</p>
          </div>
          <div class="feature-card">
            <h3>Exclusive Offers</h3>
            <p>
              Enjoy special discounts and promotions for our loyal customers.
            </p>
          </div>
          <div class="feature-card">
            <h3>Secure Payments</h3>
            <p>Your transactions are always safe and protected with us.</p>
          </div>
        </div>
      </section>

      <section class="about-team">
        <h2>Our Team</h2>
        <p>
          We're a dedicated group of movie enthusiasts and tech experts working
          together to bring you the best cinema experience possible.
        </p>
      </section>
    </main>

    <?php include 'footer.php';?>

    <script type="module" src="aboutus.js"></script>
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
      crossorigin="anonymous"
    ></script>
  </body>
</html>
