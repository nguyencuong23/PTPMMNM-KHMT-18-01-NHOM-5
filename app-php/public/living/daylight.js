import * as T from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

// A small studio environment gives metals and ceramics a window to reflect.
export function daylight(renderer, scene) {
    const studio = new RoomEnvironment();
    const generator = new T.PMREMGenerator(renderer);
    const environment = generator.fromScene(studio, .035, .1, 100, {size:128});
    studio.dispose();
    generator.dispose();
    scene.environment = environment.texture;
    scene.environmentIntensity = .23;
    renderer.toneMapping = T.ACESFilmicToneMapping;
    renderer.toneMappingExposure = .96;

    // Orthographic depth is linear. Sample the hemisphere above the visible
    // surface in metre units, so contact shading follows zoom without a halo.
    const target = new T.WebGLRenderTarget(1,1,{
        type: T.HalfFloatType, depthTexture:new T.DepthTexture(1,1), samples:2
    });
    const pass = new T.Scene();
    const screen = new T.OrthographicCamera(-1,1,1,-1,0,1);
    const uniforms = {
        cameraWorld: {value:new T.Matrix4()}, image: { value:target.texture }, depth: { value:target.depthTexture },
        size: { value:new T.Vector2() }, zoom: { value:1 }, range: { value:60 }
    };
    const quad = new T.Mesh(new T.PlaneGeometry(2,2), new T.ShaderMaterial({
        uniforms,
        vertexShader: 'void main() { gl_Position = vec4(position.xy,0.,1.); }',
        fragmentShader: `
            uniform sampler2D image, depth;
            uniform vec2 size;
            uniform float zoom, range;
            uniform mat4 cameraWorld;
            // Sunlight through the south and north windows of the cutaway.
            float pane(vec2 point, vec2 halfSize) {
                vec2 v = abs(point);
                vec2 softness = vec2(.095);
                vec2 mask = 1. - smoothstep(halfSize-softness,halfSize+softness,v);
                return mask.x*mask.y*(.46+.54*smoothstep(.0,.064,v.x));
            }
            void main() {
                vec2 uv = gl_FragCoord.xy/size;
                vec4 pixel = texture2D(image, uv);
                float z = texture2D(depth, uv).r;
                vec3 pos = vec3(gl_FragCoord.xy / zoom, -z*range);
                vec3 normal = normalize(cross(dFdx(pos), dFdy(pos)));
                float shade = 0.;
                if (z < 1.) {
                    float angle = dot(mod(floor(gl_FragCoord.xy), 4.),vec2(1.93,3.71));
                    vec2 dir = vec2(cos(angle), sin(angle));
                    for(int i=0; i<24; i++) {
                        float t = (float(i)+.5)/24.;
                        vec2 offset = dir*(1.75+t*t*min(zoom*.56,125.));
                        float d = texture2D(depth,uv + offset/size).r;
                        vec3 v = vec3(offset/zoom, (z-d)*range);
                        float dist = length(v);
                        shade += max(0., dot(normal,v)/dist-.11) * (1.-smoothstep(.025,.66,dist));
                        dir = mat2(-.73737,.67549,-.67549,-.73737)*dir;
                    }
                }
                vec3 world = (cameraWorld*vec4(pos-vec3(size*.5/zoom,.1),1.)).xyz;
                float distanceToGlass = 3.73 - abs(world.z);
                vec2 projected = world.xy+distanceToGlass*vec2(.42,.71);
                float sun = world.z>0.
                    ? pane(projected-vec2(2.625,1.48),vec2(1.16,.62))
                      + pane(projected-vec2(-2.55,1.41),vec2(.98,.66))
                    : pane(projected-vec2(-2.795,1.515),vec2(1.17,.56))
                      + pane(projected-vec2(1.87,1.91),vec2(.45,.38));
                vec3 light = vec3(.81,.83,.86) + sun * vec3(1.,.79,.51);
                gl_FragColor = vec4(pixel.rgb*light*max(.19,1.-shade*.132),pixel.a);
                #include <tonemapping_fragment>
                #include <colorspace_fragment>
            }
        `
    }));
    pass.add(quad);
    const supported = renderer.extensions.has('EXT_color_buffer_float');
    return {
        render(camera,lite) {
            if (lite || !supported) {
                renderer.render(scene,camera);
                return;
            }
            const size = renderer.getDrawingBufferSize(uniforms.size.value);
            target.setSize(size.x,size.y);
            uniforms.zoom.value = camera.zoom * renderer.getPixelRatio();
            uniforms.range.value = camera.far-camera.near;
            uniforms.cameraWorld.value.copy(camera.matrixWorld);
            renderer.setRenderTarget(target);
            renderer.render(scene,camera);
            renderer.setRenderTarget(null);
            renderer.render(pass,screen);
        },
        dispose() {
            environment.dispose();
            target.dispose();
            quad.material.dispose();
            quad.geometry.dispose();
        }
    };
}
