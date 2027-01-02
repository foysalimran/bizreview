/**
 * Drawings of the widget layouts, 120 × 90. The cards look like the review
 * cards visitors get: initial, name and date, then the stars, then the text.
 * The colors are those of the layout boxes of Eventful.
 */
const INK = "#58707F";
const LINE = "#8796A1";

function Star({ x, y, r, fill = INK }) {
  const points = Array.from({ length: 10 }, (_, i) => {
    const angle = (Math.PI / 5) * i - Math.PI / 2;
    const size = i % 2 ? r * 0.48 : r;
    return `${(x + size * Math.cos(angle)).toFixed(2)},${(y + size * Math.sin(angle)).toFixed(2)}`;
  });
  return <polygon points={points.join(" ")} fill={fill} />;
}

function Stars({ x, y, r = 2.1 }) {
  return Array.from({ length: 5 }, (_, i) => <Star key={i} x={x + r + i * r * 2.25} y={y} r={r} />);
}

function Line({ x, y, w, h = 1.5, fill = INK }) {
  return <rect x={x} y={y} width={w} height={h} rx={h / 2} fill={fill} />;
}

/** One review. `text` holds the width of each line, as a part of the card. */
function Review({ x, y, w, h, initial = "A", text = [1, 0.86, 0.6], faded }) {
  const left = x + 4;
  const inner = w - 8;
  return (
    <g opacity={faded ? 0.5 : 1}>
      <rect x={x} y={y} width={w} height={h} rx="2.6" fill="#fff" stroke={INK} strokeWidth=".8" />
      <circle cx={left + 4} cy={y + 7.6} r="4" fill={INK} />
      <text x={left + 4} y={y + 9.35} fontSize="4.9" fontWeight="700" fontFamily="Arial, sans-serif" textAnchor="middle" fill="#fff">
        {initial}
      </text>
      <Line x={left + 10.5} y={y + 4.8} w={Math.min(19, inner - 11)} h={2} fill={INK} />
      <Line x={left + 10.5} y={y + 8.7} w={Math.min(12, inner - 16)} h={1.4} fill={LINE} />
      <Stars x={left} y={y + 15.6} />
      {text.map((part, i) => (
        <Line key={i} x={left} y={y + 20 + i * 3.3} w={inner * part} />
      ))}
    </g>
  );
}

function Picture({ x, y, w, h }) {
  return (
    <g>
      <rect x={x} y={y} width={w} height={h} rx="1.6" fill={LINE} opacity=".35" />
      <circle cx={x + w * 0.74} cy={y + h * 0.3} r={Math.min(w, h) * 0.1} fill={INK} />
      <path d={`M${x + w * 0.1} ${y + h * 0.88}l${w * 0.28} ${-h * 0.42} ${w * 0.2} ${h * 0.24} ${w * 0.12} ${-h * 0.12} ${w * 0.2} ${h * 0.3}z`} fill={INK} />
    </g>
  );
}

/** One post. */
function Post({ x, y, w, h }) {
  return (
    <g>
      <rect x={x} y={y} width={w} height={h} rx="2.6" fill="#fff" stroke={INK} strokeWidth=".8" />
      <Picture x={x + 3} y={y + 3} w={w - 6} h={h - 14} />
      <Line x={x + 3} y={y + h - 8} w={w - 6} />
      <Line x={x + 3} y={y + h - 4.6} w={(w - 6) * 0.6} fill={LINE} />
    </g>
  );
}

function Arrow({ x, left }) {
  return <path d={left ? `M${x + 3.5} 38.5l-3.5 4.5 3.5 4.5` : `M${x} 38.5l3.5 4.5-3.5 4.5`} fill="none" stroke={INK} strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" />;
}

function Dots({ y }) {
  return [53.5, 60, 66.5].map((x) => <circle key={x} cx={x} cy={y} r="1.7" fill={x === 60 ? INK : LINE} />);
}

const ART = {
  grid: (
    <>
      <Review x={9} y={10} w={49} h={33} initial="A" />
      <Review x={62} y={10} w={49} h={33} initial="M" text={[1, 0.7]} />
      <Review x={9} y={47} w={49} h={33} initial="P" text={[1, 0.92, 0.45]} />
      <Review x={62} y={47} w={49} h={33} initial="J" text={[1, 0.8]} />
    </>
  ),
  slider: (
    <>
      <Arrow x={5} left />
      <Review x={14} y={25} w={44} h={36} initial="A" text={[1, 0.86, 0.94, 0.5]} />
      <Review x={62} y={25} w={44} h={36} initial="M" text={[1, 0.9, 0.7]} />
      <Arrow x={111.5} />
      <Dots y={71} />
    </>
  ),
  list: (
    <>
      <Review x={14} y={6.5} w={92} h={24} initial="A" text={[0.9]} />
      <Review x={14} y={33.5} w={92} h={24} initial="M" text={[0.65]} />
      <Review x={14} y={60.5} w={92} h={24} initial="P" text={[0.8]} />
    </>
  ),
  masonry: (
    <>
      <Review x={9} y={8} w={49} h={42} initial="A" text={[1, 0.86, 0.95, 0.9, 0.5]} />
      <Review x={9} y={54} w={49} h={27} initial="P" text={[0.8]} />
      <Review x={62} y={8} w={49} h={27} initial="M" text={[0.7]} />
      <Review x={62} y={39} w={49} h={42} initial="J" text={[1, 0.9, 0.82, 0.96, 0.4]} />
    </>
  ),
  badge: (
    <>
      <rect x="18" y="27" width="84" height="36" rx="5" fill="#fff" stroke={INK} strokeWidth=".8" />
      <text x="26" y="50.6" fontSize="16" fontWeight="700" fontFamily="Arial, sans-serif" fill={INK}>
        4.8
      </text>
      <Stars x={55} y={41} r={3.7} />
      <Line x={55} y={49.5} w={30} h={2} fill={LINE} />
    </>
  ),
  spotlight: (
    <>
      <Arrow x={9} left />
      <g transform="translate(22 13) scale(1.55)">
        <Review x={0} y={0} w={49} h={36} initial="A" text={[1, 0.86, 0.95, 0.6]} />
      </g>
      <Arrow x={107.5} />
      <Dots y={78} />
    </>
  ),
  marquee: (
    <>
      <Review x={-26} y={20} w={42} h={33} initial="K" faded />
      <Review x={20} y={20} w={38} h={33} initial="A" />
      <Review x={62} y={20} w={38} h={33} initial="M" text={[1, 0.7]} />
      <Review x={104} y={20} w={42} h={33} initial="P" faded />
      <path d="M38 68h44m-4.5-4 4.5 4-4.5 4" fill="none" stroke={INK} strokeWidth="1.7" strokeLinecap="round" strokeLinejoin="round" />
    </>
  ),
  highlight: (
    <>
      <Post x={9} y={10} w={67} h={70} />
      <Post x={80} y={10} w={31} h={33} />
      <Post x={80} y={47} w={31} h={33} />
    </>
  ),
};

/** Feeds show posts: a picture with a line of text below. */
const FEED_ART = {
  ...ART,
  grid: (
    <>
      {[9, 44, 79].map((x) => [10, 47].map((y) => <Post key={`${x}-${y}`} x={x} y={y} w={32} h={33} />))}
    </>
  ),
  slider: (
    <>
      <Arrow x={5} left />
      <Post x={14} y={24} w={44} h={38} />
      <Post x={62} y={24} w={44} h={38} />
      <Arrow x={111.5} />
      <Dots y={72} />
    </>
  ),
  list: (
    <>
      {[6.5, 33.5, 60.5].map((y) => (
        <g key={y}>
          <rect x={14} y={y} width={92} height={24} rx="2.6" fill="#fff" stroke={INK} strokeWidth=".8" />
          <Picture x={17} y={y + 3} w={26} h={18} />
          <Line x={48} y={y + 6} w={50} h={2} />
          <Line x={48} y={y + 11} w={42} />
          <Line x={48} y={y + 15.5} w={20} fill={LINE} />
        </g>
      ))}
    </>
  ),
  masonry: (
    <>
      <Post x={9} y={8} w={32} h={42} />
      <Post x={9} y={54} w={32} h={28} />
      <Post x={44} y={8} w={32} h={28} />
      <Post x={44} y={40} w={32} h={42} />
      <Post x={79} y={8} w={32} h={42} />
      <Post x={79} y={54} w={32} h={28} />
    </>
  ),
};

export default function LayoutArt({ id, posts }) {
  return (
    <svg viewBox="0 0 120 90" className="block h-auto w-full bg-white" aria-hidden="true">
      {(posts ? FEED_ART : ART)[id]}
    </svg>
  );
}
