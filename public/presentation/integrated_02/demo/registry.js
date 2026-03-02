/**
 * Screen ID → Screen 생성자/팩토리 매핑
 * HomeScreen, SearchOverlayScreen, RouteResultScreen 등록
 */
(function (global) {
  var registry = {};

  function register(screenId, factory) {
    registry[screenId] = factory;
  }

  function get(screenId) {
    return registry[screenId] || null;
  }

  global.GILIME_SCREEN_REGISTRY = {
    register: register,
    get: get,
    registry: registry
  };
})(typeof window !== 'undefined' ? window : this);
