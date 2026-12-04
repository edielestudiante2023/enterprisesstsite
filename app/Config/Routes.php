<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Rutas de enterprisesst.cycloidtalent.com.
 *
 * Las páginas públicas aceptan GET y HEAD: los rastreadores y los monitores usan HEAD
 * y una ruta solo GET les respondería 404 (lección de psyrisksite).
 *
 * @var RouteCollection $routes
 */
$routes->setAutoRoute(false);
$routes->set404Override('App\Controllers\PageNotFound::index');

// Páginas que venden
$routes->match(['get', 'head'], '/', 'Home::index');
$routes->match(['get', 'head'], 'funciones', 'Paginas::funciones');
$routes->match(['get', 'head'], 'precios', 'Paginas::precios');
$routes->match(['get', 'head'], 'como-funciona', 'Paginas::comoFunciona');
$routes->match(['get', 'head'], 'para-firmas-consultoras', 'Paginas::firmas');
$routes->match(['get', 'head'], 'para-consultores-independientes', 'Paginas::independientes');
$routes->match(['get', 'head'], 'para-empresas', 'Paginas::empresas');
$routes->match(['get', 'head'], 'preguntas-frecuentes', 'Paginas::preguntas');

// Legal
$routes->match(['get', 'head'], 'privacidad', 'Paginas::privacidad');
$routes->match(['get', 'head'], 'terminos', 'Paginas::terminos');

// Blog
$routes->match(['get', 'head'], 'blog', 'Blog::index');
$routes->match(['get', 'head'], 'blog/(:segment)', 'Blog::articulo/$1');

// Sitemap dinámico
$routes->match(['get', 'head'], 'sitemap.xml', 'Sitemap::index');

// Acceso al panel
$routes->match(['get', 'head'], 'iniciar-sesion', 'Auth::login');
$routes->post('iniciar-sesion', 'Auth::authenticate');
$routes->post('cerrar-sesion', 'Auth::logout');
$routes->match(['get', 'head'], 'recuperar-password', 'Auth::forgotPassword');
$routes->post('recuperar-password', 'Auth::sendResetEmail');
$routes->match(['get', 'head'], 'restablecer-password/(:segment)', 'Auth::showResetForm/$1');
$routes->post('restablecer-password', 'Auth::resetPassword');

// Panel de administración (filtro auth en Config/Filters.php)
$routes->group('admin', static function ($routes) {
    $routes->match(['get', 'head'], '/', static fn () => redirect()->to(base_url('admin/blog')));

    $routes->match(['get', 'head'], 'usuarios', 'Admin\Usuarios::index');
    $routes->match(['get', 'head'], 'usuarios/nuevo', 'Admin\Usuarios::create');
    $routes->post('usuarios/guardar', 'Admin\Usuarios::store');
    $routes->match(['get', 'head'], 'usuarios/editar/(:num)', 'Admin\Usuarios::edit/$1');
    $routes->post('usuarios/actualizar/(:num)', 'Admin\Usuarios::update/$1');
    $routes->post('usuarios/eliminar/(:num)', 'Admin\Usuarios::destroy/$1');

    $routes->match(['get', 'head'], 'blog', 'Admin\Blog::index');
    $routes->match(['get', 'head'], 'blog/estadisticas', 'Admin\Blog::estadisticas');
    $routes->post('blog/snapshot', 'Admin\Blog::snapshot');
    $routes->match(['get', 'head'], 'blog/crear', 'Admin\Blog::create');
    $routes->post('blog/guardar', 'Admin\Blog::store');
    $routes->match(['get', 'head'], 'blog/editar/(:num)', 'Admin\Blog::edit/$1');
    $routes->post('blog/actualizar/(:num)', 'Admin\Blog::update/$1');
    $routes->post('blog/eliminar/(:num)', 'Admin\Blog::destroy/$1');
    $routes->post('blog/toggle/(:num)', 'Admin\Blog::togglePublished/$1');

    // Contactos y campañas de correo (clonado de psyrisksite): compartir los artículos del blog.
    $routes->match(['get', 'head'], 'contactos', 'Admin\Contactos::index');
    $routes->match(['get', 'head'], 'contactos/timeline', 'Admin\Contactos::timeline');
    $routes->match(['get', 'head'], 'contactos/plantilla', 'Admin\Contactos::downloadTemplate');
    $routes->match(['get', 'head'], 'contactos/importar', 'Admin\Contactos::importForm');
    $routes->post('contactos/importar/procesar', 'Admin\Contactos::importStore');
    $routes->match(['get', 'head'], 'contactos/extraer', 'Admin\Contactos::extractForm');
    $routes->post('contactos/extraer/preview', 'Admin\Contactos::extractPreview');
    $routes->post('contactos/extraer/guardar', 'Admin\Contactos::extractStore');
    $routes->match(['get', 'head'], 'contactos/agregar', 'Admin\Contactos::addManualForm');
    $routes->post('contactos/agregar-directo', 'Admin\Contactos::addManual');
    $routes->post('contactos/eliminar/(:num)', 'Admin\Contactos::destroy/$1');
    $routes->post('contactos/toggle/(:num)', 'Admin\Contactos::toggleSubscription/$1');

    $routes->match(['get', 'head'], 'campanas', 'Admin\Campanas::index');
    $routes->match(['get', 'head'], 'campanas/nueva', 'Admin\Campanas::create');
    $routes->post('campanas/guardar', 'Admin\Campanas::store');
    $routes->match(['get', 'head'], 'campanas/editar/(:num)', 'Admin\Campanas::edit/$1');
    $routes->post('campanas/(:num)/copy/generar', 'Admin\Campanas::generateCopy/$1');
    $routes->post('campanas/(:num)/copy/guardar', 'Admin\Campanas::saveCopy/$1');
    $routes->post('campanas/(:num)/html/generar', 'Admin\Campanas::generateHtml/$1');
    $routes->post('campanas/(:num)/html/guardar', 'Admin\Campanas::saveHtml/$1');
    $routes->match(['get', 'head'], 'campanas/(:num)/preview', 'Admin\Campanas::preview/$1');
    $routes->post('campanas/(:num)/test-send', 'Admin\Campanas::testSend/$1');
    $routes->match(['get', 'head'], 'campanas/(:num)/enviar', 'Admin\Campanas::sendRedirect/$1');
    $routes->post('campanas/(:num)/enviar', 'Admin\Campanas::send/$1');
    $routes->post('campanas/eliminar/(:num)', 'Admin\Campanas::destroy/$1');
    $routes->post('campanas/(:num)/welcome/marcar', 'Admin\Campanas::markWelcome/$1');
    $routes->post('campanas/(:num)/welcome/desmarcar', 'Admin\Campanas::unmarkWelcome/$1');
});

// Baja de correos: enlace del pie (GET) y baja en un clic de Gmail/Outlook (POST, sin CSRF).
$routes->match(['get', 'head', 'post'], 'unsubscribe/(:segment)', 'Unsubscribe::show/$1');
