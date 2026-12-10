<?php include 'partials/header.php'; ?>
    <div class="container my-4">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <h1>Sign in</h1>
                <form method="post" action="signin.php">
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password">
                    </div>
                    <button type="submit" class="btn btn-primary">Sign in</button>
                </form>
              </div>
            </div>
          </div>    