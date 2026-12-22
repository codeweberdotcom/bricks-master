<?php $cw_bp = codeweber_header_breakpoint(); /* брейкпоинт сворачивания меню (Redux: header-menu-breakpoint) */ ?>
<nav class="navbar navbar-expand-<?= $cw_bp ?> center-nav transparent navbar-light">
   <div class="container flex-<?= $cw_bp ?>-row flex-nowrap align-items-center">
      <div class="navbar-brand w-100">
         <a href="./index.html">
            <img src="./assets/img/logo-dark.png" srcset="./assets/img/logo-dark@2x.png 2x" alt="" />
         </a>
      </div>
      <div class="navbar-collapse offcanvas offcanvas-nav offcanvas-start">
         <div class="offcanvas-header d-<?= $cw_bp ?>-none">
            <a href="./index.html"><img src="./assets/img/logo-light.png" srcset="./assets/img/logo-light@2x.png 2x" alt="" /></a>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
         </div>
         <div class="offcanvas-body ms-<?= $cw_bp ?>-auto d-flex flex-column h-100">
            <ul class="navbar-nav">
               <li class="nav-item"><a class="nav-link" href="#">Link</a></li>
               <li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Dropdown</a>
                  <ul class="dropdown-menu">
                     <li class="nav-item"><a class="dropdown-item" href="#">Action</a></li>
                     <li class="dropdown dropdown-submenu dropend"><a class="dropdown-item dropdown-toggle" href="#" data-bs-toggle="dropdown">Dropdown</a>
                        <ul class="dropdown-menu">
                           <li class="dropdown dropdown-submenu dropend"><a class="dropdown-item dropdown-toggle" href="#" data-bs-toggle="dropdown">Dropdown</a>
                              <ul class="dropdown-menu">
                                 <li class="nav-item"><a class="dropdown-item" href="#">Action</a></li>
                                 <li class="nav-item"><a class="dropdown-item" href="#">Another Action</a></li>
                              </ul>
                           </li>
                           <li class="nav-item"><a class="dropdown-item" href="#">Action</a></li>
                           <li class="nav-item"><a class="dropdown-item" href="#">Another Action</a></li>
                        </ul>
                     </li>
                     <li class="nav-item"><a class="dropdown-item" href="#">Another Action</a></li>
                  </ul>
               </li>
               <li class="nav-item dropdown dropdown-mega"><a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Mega Menu</a>
                  <ul class="dropdown-menu mega-menu">
                     <li class="mega-menu-content">
                        <div class="row gx-0 gx-<?= $cw_bp ?>-3">
                           <div class="col-<?= $cw_bp ?>-6">
                              <h6 class="dropdown-header">One</h6>
                              <div class="row gx-0">
                                 <div class="col-<?= $cw_bp ?>-6">
                                    <ul class="list-unstyled">
                                       <li><a class="dropdown-item" href="#">Link</a></li>
                                       <li><a class="dropdown-item" href="#">Link</a></li>
                                       <li><a class="dropdown-item" href="#">Link</a></li>
                                    </ul>
                                 </div>
                                 <!--/column -->
                                 <div class="col-<?= $cw_bp ?>-6">
                                    <ul class="list-unstyled">
                                       <li><a class="dropdown-item" href="#">Link</a></li>
                                       <li><a class="dropdown-item" href="#">Link</a></li>
                                       <li><a class="dropdown-item" href="#">Link</a></li>
                                    </ul>
                                 </div>
                                 <!--/column -->
                              </div>
                              <!--/.row -->
                           </div>
                           <!--/column -->
                           <div class="col-<?= $cw_bp ?>-3">
                              <h6 class="dropdown-header">Two</h6>
                              <ul class="list-unstyled">
                                 <li><a class="dropdown-item" href="#">Link</a></li>
                                 <li><a class="dropdown-item" href="#">Link</a></li>
                                 <li><a class="dropdown-item" href="#">Link</a></li>
                              </ul>
                           </div>
                           <!--/column -->
                           <div class="col-<?= $cw_bp ?>-3">
                              <h6 class="dropdown-header">Three</h6>
                              <ul class="list-unstyled">
                                 <li><a class="dropdown-item" href="#">Link</a></li>
                                 <li><a class="dropdown-item" href="#">Link</a></li>
                                 <li><a class="dropdown-item" href="#">Link</a></li>
                              </ul>
                           </div>
                           <!--/column -->
                        </div>
                        <!--/.row -->
                     </li>
                     <!--/.mega-menu-content-->
                  </ul>
                  <!--/.dropdown-menu -->
               </li>
               <li class="nav-item dropdown">
                  <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Dropdown Large</a>
                  <div class="dropdown-menu dropdown-lg">
                     <div class="dropdown-lg-content">
                        <div>
                           <h6 class="dropdown-header">One</h6>
                           <ul class="list-unstyled">
                              <li><a class="dropdown-item" href="#">Link</a></li>
                              <li><a class="dropdown-item" href="#">Link</a></li>
                              <li><a class="dropdown-item" href="#">Another Link</a></li>
                           </ul>
                        </div>
                        <!-- /.column -->
                        <div>
                           <h6 class="dropdown-header">Two</h6>
                           <ul class="list-unstyled">
                              <li><a class="dropdown-item" href="#">Link</a></li>
                              <li><a class="dropdown-item" href="#">Link</a></li>
                              <li><a class="dropdown-item" href="#">Another Link</a></li>
                           </ul>
                        </div>
                        <!-- /.column -->
                     </div>
                     <!-- /auto-column -->
                  </div>
               </li>
            </ul>
            <!-- /.navbar-nav -->
            <div class="d-<?= $cw_bp ?>-none mt-auto pt-6 pb-6 order-4">
               <a href="mailto:first.last@email.com" class="link-inverse">info@email.com</a>
               <br /> 00 (123) 456 78 90 <br />
               <?php
               if (function_exists('codeweber_social_links')) {
                  // Простые нецветные/тёмные иконки (type2 = social-muted) под светлый фон
                  echo codeweber_social_links('mt-4', 'type2', 'md', 'primary', 'solid', 'circle');
               }
               ?>
               <!-- /.social -->
            </div>
            <!-- /offcanvas-nav-other -->
         </div>
         <!-- /.offcanvas-body -->
      </div>
      <!-- /.navbar-collapse -->
      <div class="navbar-other w-100 d-flex ms-auto">
         <ul class="navbar-nav flex-row align-items-center ms-auto">
            <li class="nav-item dropdown language-select text-uppercase">
               <a class="nav-link dropdown-item dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">En</a>
               <ul class="dropdown-menu">
                  <li class="nav-item"><a class="dropdown-item" href="#">En</a></li>
                  <li class="nav-item"><a class="dropdown-item" href="#">De</a></li>
                  <li class="nav-item"><a class="dropdown-item" href="#">Es</a></li>
               </ul>
            </li>
            <li class="nav-item d-none d-md-block">
               <a href="./contact.html" class="btn btn-sm btn-primary rounded-pill">Contact</a>
            </li>
            <li class="nav-item d-<?= $cw_bp ?>-none">
               <button class="hamburger offcanvas-nav-btn"><span></span></button>
            </li>
         </ul>
         <!-- /.navbar-nav -->
      </div>
      <!-- /.navbar-other -->
   </div>
   <!-- /.container -->
</nav>
<!-- /.navbar -->