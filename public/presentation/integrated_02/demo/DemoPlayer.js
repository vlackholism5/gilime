/**
 * DemoPlayer — 시나리오 step 진행 엔진 (상태 머신/stepper)
 * load(scenarioId) → start() → nextStep() 반복. dataRef fetch 후 Screen에 전달.
 */
(function (global) {
  var ANIM = global.GILIME_DEMO_ANIMATIONS;
  var REG = global.GILIME_SCREEN_REGISTRY;

  function DemoPlayer(containerEl, scenarioId, options) {
    this.container = containerEl;
    this.scenarioId = scenarioId;
    this.options = options || {};
    this.scenario = null;
    this.scenarioData = null;
    this.currentStep = 0;
    this.dataRefs = {};
    this.onStepChange = null;
    this.onComplete = null;
  }

  DemoPlayer.prototype.getDataBase = function () {
    return '';
  };

  DemoPlayer.prototype.load = function () {
    var self = this;
    var base = this.getDataBase();
    return fetch((base ? base + '/' : '') + 'data/scenario.json')
      .then(function (r) { return r.json(); })
      .then(function (data) {
        self.scenarioData = data;
        var scenario = (data.scenarios || []).find(function (s) { return s.id === self.scenarioId; });
        self.scenario = scenario;
        if (!scenario || !scenario.steps || !scenario.steps.length) {
          return Promise.reject(new Error('Scenario not found: ' + self.scenarioId));
        }
        var refs = [];
        scenario.steps.forEach(function (step) {
          if (step.dataRef && refs.indexOf(step.dataRef) === -1) refs.push(step.dataRef);
        });
        return Promise.all(refs.map(function (ref) {
          var url = (base ? base + '/' : '') + 'data/' + ref;
          return fetch(url).then(function (res) { return res.json(); }).then(function (json) {
            self.dataRefs[ref] = json;
          });
        }));
      });
  };

  DemoPlayer.prototype.start = function () {
    this.currentStep = 0;
    this.container.innerHTML = '';
    this.runStep(0);
    this.notifyStepChange();
  };

  DemoPlayer.prototype.nextStep = function () {
    var steps = this.scenario && this.scenario.steps ? this.scenario.steps : [];
    if (this.currentStep >= steps.length - 1) {
      if (this.onComplete) this.onComplete();
      return false;
    }
    this.currentStep += 1;
    this.runStep(this.currentStep);
    this.notifyStepChange();
    return true;
  };

  DemoPlayer.prototype.notifyStepChange = function () {
    if (this.onStepChange) {
      this.onStepChange({
        currentStep: this.currentStep,
        totalSteps: (this.scenario && this.scenario.steps) ? this.scenario.steps.length : 0,
        isLast: this.currentStep >= (this.scenario.steps.length - 1)
      });
    }
  };

  DemoPlayer.prototype.runStep = function (stepIndex) {
    var steps = this.scenario.steps;
    if (stepIndex < 0 || stepIndex >= steps.length) return;
    var step = steps[stepIndex];
    var screenId = step.screen || this.scenario.screenId;
    var Screen = REG && REG.get(screenId);
    if (!Screen) return;

    var data = null;
    if (step.dataRef && this.dataRefs[step.dataRef]) {
      data = this.dataRefs[step.dataRef];
    }

    var action = step.action || 'render';
    var animName = step.animation || 'fadeIn';

    if (action === 'render') {
      Screen.render(this.container, data);
      var els = Screen.getElementsForStep ? Screen.getElementsForStep(stepIndex, this.container) : [];
      this.playAnimation(animName, els, step);
    } else if (action === 'transition') {
      Screen.render(this.container, data);
      var overlay = this.container.querySelector('.demo-overlay, .demo-overlay-visible');
      this.playAnimation(animName, overlay ? [overlay] : [], step);
    } else if (action === 'type' && step.target && step.value) {
      var targetEl = this.container.querySelector(step.target);
      if (targetEl && ANIM && ANIM.cursorType) {
        ANIM.cursorType(targetEl, step.value, step).play();
      }
    } else if (action === 'click' && step.target) {
      var btn = this.container.querySelector(step.target);
      if (btn && ANIM && ANIM.buttonPress) {
        ANIM.buttonPress(btn, step).play();
      }
    }
  };

  DemoPlayer.prototype.playAnimation = function (animName, els, step) {
    if (!ANIM || !ANIM[animName]) return;
    var tl = ANIM[animName](els, step);
    if (tl && tl.play) tl.play();
  };

  DemoPlayer.prototype.reset = function () {
    this.currentStep = 0;
    this.container.innerHTML = '';
    this.notifyStepChange();
  };

  global.GILIME_DEMO_PLAYER = DemoPlayer;
})(typeof window !== 'undefined' ? window : this);
