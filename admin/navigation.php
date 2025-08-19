<!-- Add these to your head or before closing body -->
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
<script src="https://code.jquery.com/jquery-3.3.1.slim.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>

<!-- Navbar -->
<!-- <nav class="navbar navbar-top">
    <div class="container-fluid">
        <div class="navbar-header">
            <button type="button" id="sidebarCollapse" class="btn btn-toggle">
                <i class="fa fa-bars"></i>
                <i class="fa fa-times" style="display: none;"></i>
            </button>
            <a class="navbar-brand" href="#">Admin Dashboard</a>
        </div>
        <div class="navbar-right">
            <form class="navbar-form search-form">
                <div class="input-group">
                    <input type="text" class="form-control" placeholder="Search...">
                    <span class="input-group-btn">
                        <button class="btn btn-search" type="button">
                            <i class="fa fa-search"></i>
                        </button>
                    </span>
                </div>
            </form>
            <ul class="nav navbar-nav navbar-icons">
                <li><a href="#"><i class="fa fa-bell"></i></a></li>
                <li><a href="#"><i class="fa fa-envelope"></i></a></li>
                <li><a href="#"><i class="fa fa-cog"></i></a></li>
                <li><a href="#"><i class="fa fa-user"></i></a></li>
            </ul>
        </div>
    </div>
</nav> -->

<!-- Sidebar -->
<!-- <nav id="sidebar" class="sidebar">
    <div class="sidebar-header">
        <h3>Menu</h3>
    </div>
   
    <ul class="list-unstyled components">
        <li class="active">
            <a href="#"><i class="fa fa-home"></i> Dashboard</a>
        </li>
        <li>
            <a href="showing.php"><i class="fa fa-film"></i> Now Showing</a>
        </li>
        <li>
            <a href="coming.php"><i class="fa fa-calendar"></i> Coming Soon</a>
        </li>
        <li>
            <a href="slides.php"><i class="fa fa-image"></i> Slider</a>
        </li>
        <li>
            <a href="#"><i class="fa fa-users"></i> Users</a>
        </li>
        <li>
            <a href="#"><i class="fa fa-ticket"></i> Bookings</a>
        </li>
        <li>
            <a href="#"><i class="fa fa-cog"></i> Settings</a>
        </li>
    </ul>
</nav> -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
    <style>
        body {
            overflow-x: hidden;
        }
        
        .nav-wrap {
            display: flex;
            width: 100%;
            align-items: stretch;
        }

        /* General Styles */
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #f5f6fa;
    overflow-x: hidden;
}

.nav-wrap {
    display: flex;
    width: 100%;
    align-items: stretch;
    min-height: 100vh;
}

/* Sidebar Styles */
#sidebar {
    min-width: 250px;
    max-width: 250px;
    background: #2c3e50;
    color: #fff;
    transition: all 0.3s;
    position: relative;
    min-height: 100vh;
    box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
}

#sidebar.active {
    margin-left: -250px;
}

.sidebar-header {
    padding: 20px;
    background: #34495e;
    text-align: center;
}

.sidebar-header h3 {
    color: #fff;
    margin: 0;
    font-weight: 600;
}

#sidebar ul.components {
    padding: 20px 0;
}

#sidebar ul li a {
    padding: 15px 20px;
    font-size: 1em;
    display: block;
    color: #ecf0f1;
    text-decoration: none;
    transition: all 0.3s;
    border-left: 3px solid transparent;
}

#sidebar ul li a:hover {
    color: #fff;
    background: #34495e;
    border-left: 3px solid #3498db;
}

#sidebar ul li a i {
    margin-right: 10px;
    font-size: 1.1em;
    width: 20px;
    text-align: center;
}

#sidebar ul li.active > a {
    background: #34495e;
    border-left: 3px solid #3498db;
    color: #fff;
}

/* Navbar Styles */
.navbar-top {
    padding: 15px 20px;
    background: #fff;
    border: none;
    border-radius: 0;
    margin-bottom: 0;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
}

.navbar-brand {
    font-weight: 700;
    font-size: 1.4em;
    color: #2c3e50 !important;
}

.btn-toggle {
    background: transparent;
    border: none;
    padding: 5px 10px;
    margin-right: 15px;
    font-size: 1.2em;
    color: #7f8c8d;
    cursor: pointer;
    transition: all 0.3s;
}

.btn-toggle:hover {
    color: #2c3e50;
}

.navbar-form {
    margin-right: 20px;
}

.search-form .input-group {
    width: 250px;
}

.search-form .form-control {
    border-radius: 20px;
    padding: 10px 15px;
    border: 1px solid #ddd;
    box-shadow: none;
}

.search-form .btn-search {
    background: transparent;
    border: none;
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: #7f8c8d;
}

.navbar-icons {
    display: flex;
    align-items: center;
}

.navbar-icons li {
    margin-left: 15px;
    list-style: none;
}

.navbar-icons li a {
    color: #7f8c8d;
    font-size: 1.2em;
    transition: all 0.3s;
    display: block;
    width: 40px;
    height: 40px;
    line-height: 40px;
    text-align: center;
    border-radius: 50%;
}

.navbar-icons li a:hover {
    color: #2c3e50;
    background: #f1f1f1;
}

/* Content Area */
.content {
    width: 100%;
    padding: 20px;
    min-height: 100vh;
    transition: all 0.3s;
    background: #f5f6fa;
}

/* Responsive Styles */
@media (max-width: 768px) {
    #sidebar {
        margin-left: -250px;
    }
    #sidebar.active {
        margin-left: 0;
    }
    
    .search-form .input-group {
        width: 180px;
    }
    
    .navbar-icons li {
        margin-left: 10px;
    }
}
        
        #sidebar {
            min-width: 250px;
            max-width: 250px;
            min-height: 100vh;
            transition: all 0.3s;
            background: #7386D5;
            color: #fff;
        }
        
        #sidebar.active {
            margin-left: -250px;
        }
        
        .content {
            width: 100%;
            padding: 20px;
            min-height: 100vh;
            transition: all 0.3s;
        }
        
        .btn-toggle .fa-times {
            display: none;
        }
        
        #sidebar.active + .content {
            width: 100%;
        }
        
        @media (max-width: 768px) {
            #sidebar {
                margin-left: -250px;
            }
            #sidebar.active {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
   

    <script src="https://code.jquery.com/jquery-3.3.1.slim.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#sidebarCollapse').on('click', function() {
                $('#sidebar').toggleClass('active');
                $(this).find('.fa-bars, .fa-times').toggle();
            });
        });
    </script>
</body>
</html>