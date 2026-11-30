 
 <?php
 if (isset($_SESSION["user_id"]) && !isset($_SESSION["csrf_token"])) {
     $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
 }

 $pages = [["name" => "Home", 
              "url"=> '/Proiect-De-Messaging/index.php',
              "roles" => ["guest", "user", "admin"]],
             ["name" => "Chat Rooms", 
              "url"=> "/Proiect-De-Messaging/pages/chat-rooms.php",
              "roles" => ["guest", "user", "admin"]],
              ["name" => "Profile", 
              "url"=> "/Proiect-De-Messaging/pages/profile.php",
              "roles" => ["user", "admin"]],
               ["name" => "Login", 
              "url"=> "/Proiect-De-Messaging/pages/login.php",
              "roles" => ["guest"]],
              ["name" => "Admin", 
              "url"=> "/Proiect-De-Messaging/pages/admin.php",
              "roles" => ["admin"]]];

    $role = isset($_SESSION["user_id"]) ? "user" : "guest";
    function hasRole($role, $page) {
        return in_array($role, $page["roles"]);
    };
 ?>
 
 <header>
        <nav>
            <ul>
            <?php foreach ($pages as $page): ?>

                <?php if (hasRole($role, $page)): ?>
                <li><a href="<?= $page["url"]?>">
                        <?= $page["name"]?>
                    </a>
                </li>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (isset($_SESSION["user_id"])): ?>
                <li class="nav-logout-item">
                    <form action="/Proiect-De-Messaging/pages/logout.php" method="post">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>"
                        >
                        <button class="nav-logout" type="submit">Log out</button>
                    </form>
                </li>
            <?php endif; ?>
            </ul>
          
        </nav>


        <button id="menu-button">≡</button>
        <div id="menu">
            <ul id="menu-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="/Proiect-De-Messaging/pages/chat-rooms.php#create-room-form">Create Chat Room</a></li>
                <li><a href="">Join a Chat Room</a></li>
                <li><a href="">About</a></li>
            </ul>
        </div>
        
    </header>