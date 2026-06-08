const codeChars = "01{}[]()<>+-*/=;:.,#%";
const drops = [];
const ribbons = [];
const bursts = [];
const clickEffects = [];

function setup() {
  const canvas = createCanvas(windowWidth, windowHeight);
  canvas.addClass('p5-canvas');
  canvas.position(0, 0);
  canvas.style('z-index', '0');
  canvas.style('pointer-events', 'none');
  textFont('monospace');
  textSize(16);
  frameRate(50);

  for (let i = 0; i < width / 20; i++) {
    drops.push(new CodeDrop(i * 20, random(-height, 0)));
  }

  for (let i = 0; i < 5; i++) {
    ribbons.push(new BezierRibbon(i));
  }

  document.addEventListener('click', handleClickEffect);
}

function draw() {
  background(0, 16);

  ribbons.forEach((ribbon) => ribbon.display());
  drops.forEach((drop) => drop.update());

  for (let i = clickEffects.length - 1; i >= 0; i--) {
    clickEffects[i].update();
    if (clickEffects[i].finished()) {
      clickEffects.splice(i, 1);
    }
  }

  for (let i = bursts.length - 1; i >= 0; i--) {
    bursts[i].update();
    if (bursts[i].finished()) {
      bursts.splice(i, 1);
    }
  }
}

function handleClickEffect(event) {
  const target = event.target.closest('a, button, input[type="submit"], input[type="button"], .lang-btn');
  if (!target) return;

  const rect = target.getBoundingClientRect();
  const x = rect.left + rect.width / 2;
  const y = rect.top + rect.height / 2;

  clickEffects.push(new ClickBezierEffect(x, y));
  for (let i = 0; i < 6; i++) {
    bursts.push(new InteractionBurst(x + random(-14, 14), y + random(-14, 14)));
  }
}

function windowResized() {
  resizeCanvas(windowWidth, windowHeight);
}

function mousePressed() {
  bursts.push(new InteractionBurst(mouseX, mouseY));
}

function touchStarted() {
  bursts.push(new InteractionBurst(mouseX, mouseY));
  return false;
}

class CodeDrop {
  constructor(x, y) {
    this.x = x;
    this.y = y;
    this.speed = random(1.8, 5.2);
    this.length = floor(random(6, 12));
    this.chars = Array.from({ length: this.length }, () => randomChar());
  }

  update() {
    fill(28, 28, 28, 160);
    noStroke();
    textSize(16);
    textLeading(18);

    for (let i = 0; i < this.chars.length; i++) {
      text(this.chars[i], this.x, this.y - i * 18);
    }

    this.y += this.speed;
    if (this.y > height + this.length * 18) {
      this.reset();
    }

    if (frameCount % 6 === 0) {
      this.chars[floor(random(this.chars.length))] = randomChar();
    }
  }

  reset() {
    this.y = random(-height, 0);
    this.speed = random(1.8, 5.2);
    this.length = floor(random(6, 12));
    this.chars = Array.from({ length: this.length }, () => randomChar());
  }
}

class BezierRibbon {
  constructor(index) {
    this.index = index;
    this.baseY = height * 0.14 + index * height * 0.14;
    this.color = [255, 160 - index * 25, 80 + index * 20, 70];
    this.offset = random(1000);
  }

  display() {
    const curveY = this.baseY + sin((frameCount * 0.008) + this.index * 1.2) * 40;
    const controlA = createVector(width * 0.25, curveY + noise(this.offset, frameCount * 0.005) * 120 - 60);
    const controlB = createVector(width * 0.75, curveY + noise(this.offset + 1, frameCount * 0.005) * 120 - 60);
    const start = createVector(-120, curveY - 35);
    const end = createVector(width + 120, curveY + 35);

    strokeWeight(2.2);
    noFill();
    stroke(...this.color);
    bezier(start.x, start.y, controlA.x, controlA.y, controlB.x, controlB.y, end.x, end.y);

    for (let i = 0; i < 5; i++) {
      const t = i / 4;
      const px = bezierPoint(start.x, controlA.x, controlB.x, end.x, t);
      const py = bezierPoint(start.y, controlA.y, controlB.y, end.y, t);
      stroke(255, 255, 255, 90);
      point(px, py);
    }
  }
}

class InteractionBurst {
  constructor(x, y) {
    this.particles = [];
    this.life = 42;

    for (let i = 0; i < 14; i++) {
      const angle = random(TAU);
      const speed = random(2.5, 6.5);
      this.particles.push({
        pos: createVector(x, y),
        vel: createVector(cos(angle), sin(angle)).mult(speed),
        char: randomChar(),
        alpha: 220,
      });
    }
  }

  update() {
    this.life -= 1;
    textSize(18);

    this.particles.forEach((particle) => {
      particle.pos.add(particle.vel);
      particle.vel.mult(0.92);
      particle.alpha = max(0, particle.alpha - 6);
      fill(255, 210, 140, particle.alpha);
      noStroke();
      text(particle.char, particle.pos.x, particle.pos.y);
    });
  }

  finished() {
    return this.life <= 0;
  }
}

class ClickBezierEffect {
  constructor(x, y) {
    this.start = createVector(x, y);
    this.end = createVector(random(width * 0.2, width * 0.8), random(height * 0.2, height * 0.8));
    this.controlA = createVector(random(width * 0.05, width * 0.95), y + random(-120, 120));
    this.controlB = createVector(random(width * 0.05, width * 0.95), this.end.y + random(-120, 120));
    this.life = 38;
    this.alpha = 220;
    this.weight = random(2.5, 4.5);
  }

  update() {
    this.life -= 1;
    this.alpha = max(0, this.alpha - 6);
    stroke(120, 220, 255, this.alpha);
    strokeWeight(this.weight);
    noFill();
    bezier(this.start.x, this.start.y, this.controlA.x, this.controlA.y, this.controlB.x, this.controlB.y, this.end.x, this.end.y);

    for (let i = 0; i < 5; i++) {
      const t = i / 4;
      const px = bezierPoint(this.start.x, this.controlA.x, this.controlB.x, this.end.x, t);
      const py = bezierPoint(this.start.y, this.controlA.y, this.controlB.y, this.end.y, t);
      fill(255, 255, 255, this.alpha * 0.35);
      noStroke();
      text(randomChar(), px, py);
    }

    if (this.life % 8 === 0) {
      stroke(180, 240, 255, this.alpha * 0.5);
      strokeWeight(1.2);
      const jitter = random(-10, 10);
      bezier(this.start.x + jitter, this.start.y + jitter, this.controlA.x, this.controlA.y, this.controlB.x, this.controlB.y, this.end.x, this.end.y);
    }
  }

  finished() {
    return this.life <= 0;
  }
}

function randomChar() {
  return codeChars.charAt(floor(random(codeChars.length)));
}
